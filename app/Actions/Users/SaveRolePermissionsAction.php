<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Users\AdminAccountGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SaveRolePermissionsAction
{
    /** @param list<string> $permissions */
    public function execute(User $actor, string $roleName, array $permissions): void
    {
        abort_unless(in_array($roleName, AdminAccountGuard::ROLES, true), 404);
        Validator::make(['permissions' => $permissions], ['permissions' => ['array', 'max:100'], 'permissions.*' => ['string', 'distinct', Rule::exists('permissions', 'name')->where('guard_name', 'web')]])->validate();
        try {
            DB::transaction(function () use ($actor, $roleName, $permissions): void {
                // Same global role/user lock order as account and assignment mutations.
                $freshActor = app(AdminAccountGuard::class)->lockSubject($actor, $actor->id);
                Gate::forUser($freshActor)->authorize('viewAny', User::class);
                abort_unless($freshActor->can('manage-settings'), 403);
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
                $role->syncPermissions($permissions);
                app(PermissionRegistrar::class)->forgetCachedPermissions();
                $eligible = User::role('super_admin')->where('is_active', true)->whereNotNull('email_verified_at')->get()
                    ->contains(fn (User $user) => Gate::forUser($user)->allows('viewAny', User::class) && $user->can('manage-settings'));
                if (! $eligible) {
                    throw ValidationException::withMessages(['permissions' => 'Setidaknya satu Super Admin aktif dan terverifikasi harus tetap dapat mengelola pengguna dan pengaturan sistem.']);
                }
                app(AuditRecorder::class)->record('ROLE_PERMISSIONS_UPDATED', $freshActor, $role, metadata: ['to_role' => $roleName]);
            });
        } finally {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
}
