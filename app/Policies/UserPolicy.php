<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewDashboard(User $user): bool
    {
        return $user->canAccessApplication() && $user->can('view-submission')
            && $user->hasAnyRole(['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka']);
    }

    public function viewAny(User $user): bool
    {
        return $user->canAccessApplication() && $user->hasRole('super_admin') && $user->can('manage-users');
    }

    public function view(User $user, User $subject): bool
    {
        return $user->canAccessApplication() && ($user->is($subject) || $this->viewAny($user));
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, User $subject): bool
    {
        // Profile self-service remains in the existing Fortify/Livewire screens.
        return $this->viewAny($user);
    }

    public function delete(User $user, User $subject): bool
    {
        return false;
    }
}
