<?php

namespace App\Services\Integrations;

use App\Models\User;

class IntegrationAccess
{
    public function administer(User $user): bool
    {
        return $user->canAccessApplication() && $user->hasVerifiedEmail() && $user->hasRole('super_admin')
            && ! $user->hasAnyRole(['mahasiswa', 'kepala_bagian']) && $user->can('manage-settings');
    }

    public function mapIdentities(User $user): bool
    {
        return $this->administer($user) && $user->can('manage-users');
    }
}
