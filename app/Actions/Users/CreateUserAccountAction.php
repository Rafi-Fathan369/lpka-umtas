<?php

namespace App\Actions\Users;

use App\Http\Requests\Users\CreateUserAccountRequest;
use App\Models\Achievement;
use App\Models\User;
use App\Services\Achievements\AchievementStudentIdentity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateUserAccountAction
{
    /** @param array<string, mixed> $data */
    public function execute(User $actor, array $data): User
    {
        return DB::transaction(function () use ($actor, $data): User {
            $actor = $actor->fresh();
            abort_unless($actor instanceof User && $actor->hasVerifiedEmail(), 403);
            Gate::forUser($actor)->authorize('create', User::class);
            $request = new CreateUserAccountRequest;
            $request->merge($data);
            $attributes = Validator::make($data, $request->rules())->validate();
            if (User::withTrashed()->whereRaw('LOWER(email) = ?', [$attributes['email']])->exists()) {
                throw ValidationException::withMessages(['email' => 'Email sudah digunakan atau dipertahankan untuk akun historis.']);
            }
            $user = User::create(collect($attributes)->only(['name', 'email', 'password', 'nim', 'phone', 'is_active'])->all()
                + ['division_id' => $attributes['role'] === 'kepala_bagian' ? ($attributes['division_id'] ?? null) : null]);

            $user = app(AssignUserRoleAction::class)->handle($actor, $user, $attributes['role'], $user->division_id);
            if (Gate::forUser($actor)->allows('masters', Achievement::class)) {
                app(AchievementStudentIdentity::class)->confirm($actor, $user);
            }

            return $user;
        });
    }
}
