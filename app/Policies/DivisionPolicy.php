<?php

namespace App\Policies;

use App\Models\Division;
use App\Models\User;

class DivisionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessApplication()
            && $user->hasAnyRole(['super_admin', 'kepala_lpka', 'kepala_bagian']);
    }

    public function view(User $user, Division $division): bool
    {
        if (! $user->canAccessApplication()) {
            return false;
        }

        // A Kepala Bagian's division boundary applies even if extra permissions are granted.
        if ($user->hasRole('kepala_bagian')) {
            return $user->division_id === $division->id;
        }

        return $user->hasAnyRole(['super_admin', 'kepala_lpka']);
    }

    public function create(User $user): bool
    {
        return $user->canAccessApplication() && $user->hasRole('super_admin') && $user->can('manage-settings');
    }

    public function update(User $user, Division $division): bool
    {
        return $this->create($user) && $this->view($user, $division);
    }

    public function delete(User $user, Division $division): bool
    {
        // Deactivate master data instead of deleting it.
        return false;
    }
}
