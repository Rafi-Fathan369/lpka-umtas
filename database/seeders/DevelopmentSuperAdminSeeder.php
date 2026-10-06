<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use LogicException;

class DevelopmentSuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $email = 'super-admin@lpka.test';
        $existing = User::where('email', $email)->first();

        if ($existing) {
            if (! $existing->hasRole('super_admin')) {
                throw new LogicException('Email akun development sudah digunakan oleh akun non-admin.');
            }

            return;
        }

        $password = Str::password(24);
        $user = User::create([
            'name' => 'Super Admin Development',
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole('super_admin');

        if (app()->environment('local')) {
            $this->command->info("Development login: {$email}");
            $this->command->info("Generated development password (shown once): {$password}");
        }
    }
}
