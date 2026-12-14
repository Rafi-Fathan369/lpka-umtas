<?php

namespace App\Actions\Users;

use App\Models\Achievement;
use App\Models\User;
use App\Services\Achievements\AchievementStudentIdentity;
use App\Services\Audit\AuditRecorder;
use App\Services\Users\AdminAccountGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaveUserAccountAction
{
    /** @return array<string, mixed> */
    public function rules(User $subject): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('users', 'email')->ignore($subject->id)],
            'phone' => ['nullable', 'string', 'max:50'], 'nim' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nim')->ignore($subject->id)], 'is_active' => ['required', 'boolean']];
    }

    /** @param array<string, mixed> $data */
    public function execute(User $actor, User $subject, array $data): User
    {
        Gate::forUser($actor)->authorize('update', $subject);

        return DB::transaction(function () use ($actor, $subject, $data): User {
            $guard = app(AdminAccountGuard::class);
            $subject = $guard->lockSubject($actor, $subject->id);
            $attributes = Validator::make($data, $this->rules($subject))->validate();
            if (User::whereKeyNot($subject->id)->whereRaw('LOWER(email) = ?', [$attributes['email']])->exists()) {
                throw ValidationException::withMessages(['email' => 'Email sudah digunakan akun lain.']);
            }
            $emailChanged = $attributes['email'] !== $subject->email;
            $guard->protectLastAdministrator($subject, (bool) $attributes['is_active'], ! $emailChanged && $subject->hasVerifiedEmail(), $subject->hasRole('super_admin'));
            $subject->fill($attributes);
            if ($emailChanged) {
                $subject->email_verified_at = null;
            }
            if ($emailChanged || $subject->isDirty('is_active')) {
                $subject->remember_token = Str::random(60);
            }
            $subject->save();
            if (Gate::forUser($actor)->allows('masters', Achievement::class)) {
                app(AchievementStudentIdentity::class)->confirm($actor, $subject);
            }
            app(AuditRecorder::class)->record('USER_PROFILE_ADMIN_UPDATED', $actor, $subject, $subject->division_id);

            return $subject->refresh();
        });
    }
}
