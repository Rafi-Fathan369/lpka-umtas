<?php

namespace App\Actions\Users;

use App\Models\Division;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Users\AdminAccountGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class AssignUserRoleAction
{
    public function handle(User $actor, User $user, string $role, ?int $divisionId = null): User
    {
        Gate::forUser($actor)->authorize('update', $user);

        Validator::make(['role' => $role, 'division_id' => $divisionId], [
            'role' => ['required', Rule::in(['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka'])],
            'division_id' => [
                Rule::requiredIf($role === 'kepala_bagian'),
                'nullable', 'integer', Rule::exists('divisions', 'id')->where('is_active', true),
            ],
        ], [
            'division_id.required' => 'Kepala Bagian wajib memiliki bagian.',
            'division_id.exists' => 'Bagian yang dipilih harus aktif.',
            'role.in' => 'Peran yang dipilih tidak tersedia.',
        ])->validate();

        return DB::transaction(function () use ($actor, $user, $role, $divisionId) {
            $guard = app(AdminAccountGuard::class);
            $user = $guard->lockSubject($actor, $user->id);
            $guard->protectLastAdministrator($user, $user->is_active, $user->hasVerifiedEmail(), $role === 'super_admin');
            if ($role === 'kepala_bagian') {
                abort_unless(Division::active()->whereKey($divisionId)->lockForUpdate()->exists(), 422);
            } else {
                $divisionId = null;
            }
            $previousRoles = $user->getRoleNames()->all();
            $previousDivision = $user->division_id;
            // Remove the division-bound role before clearing its division.
            if ($role !== 'kepala_bagian') {
                $user->syncRoles($role);
            }

            $user->division_id = $divisionId;
            $user->save();
            $user->syncRoles($role);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            app(AuditRecorder::class)->record('USER_ROLE_CHANGED', $actor, $user, $divisionId, ['from_division_id' => $previousDivision, 'to_division_id' => $divisionId, 'to_role' => $role]);
            DB::afterCommit(fn () => Log::notice('USER_ROLE_CHANGED', [
                'actor_id' => $actor->id,
                'user_id' => $user->id,
                'from_roles' => $previousRoles,
                'to_role' => $role,
                'from_division_id' => $previousDivision,
                'to_division_id' => $divisionId,
            ]));

            return $user->refresh();
        });
    }
}
