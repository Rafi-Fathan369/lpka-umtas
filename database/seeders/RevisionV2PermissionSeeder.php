<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RevisionV2PermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $role = Role::where('name', 'kepala_lpka')->where('guard_name', 'web')->lockForUpdate()->first();
            $permission = Permission::where('name', 'upload-report-archive')->where('guard_name', 'web')->first();
            if (! $role || ! $permission) {
                throw new RuntimeException('Peran dan kapabilitas Phase 1 harus tersedia terlebih dahulu.');
            }
            if (! $role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
                app(AuditRecorder::class)->record('ROLE_PERMISSION_GRANTED', Auth::user() instanceof User ? Auth::user() : null, $role, metadata: ['to_role' => 'kepala_lpka']);
            }
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
