<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function () {
            $permissions = [
                'view-submission', 'create-submission', 'verify-submission',
                'review-division-submission', 'approve-head-submission',
                'request-revision', 'reject-submission', 'manage-news',
                'manage-questionnaires', 'manage-users', 'manage-services',
                'manage-quick-links', 'manage-downloads', 'upload-report-archive',
                'view-own-report-archive', 'view-all-report-archive',
                'view-system-report', 'manage-settings',
            ];

            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission, 'web');
            }

            $roles = [
                'mahasiswa' => ['view-submission', 'create-submission'],
                'super_admin' => array_values(array_diff($permissions, [
                    'review-division-submission', 'approve-head-submission',
                ])),
                'kepala_bagian' => [
                    'view-submission', 'review-division-submission',
                    'request-revision', 'reject-submission', 'upload-report-archive',
                    'view-own-report-archive', 'view-system-report',
                ],
                'kepala_lpka' => [
                    'view-submission', 'approve-head-submission',
                    'request-revision', 'reject-submission',
                    'view-all-report-archive', 'view-system-report', 'upload-report-archive',
                ],
            ];

            foreach ($roles as $name => $rolePermissions) {
                Role::findOrCreate($name, 'web')->syncPermissions($rolePermissions);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
