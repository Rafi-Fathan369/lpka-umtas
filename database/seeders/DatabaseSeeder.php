<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            DivisionSeeder::class,
            RolePermissionSeeder::class,
            DevelopmentSuperAdminSeeder::class,
            ServiceMasterSeeder::class,
            PublicWebsiteSeeder::class,
            ReportTypeSeeder::class,
            AchievementOptionSeeder::class,
        ]);
    }
}
