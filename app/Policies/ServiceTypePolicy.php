<?php

namespace App\Policies;

use App\Models\ServiceType;
use App\Models\User;

class ServiceTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessApplication() && $user->hasRole('super_admin') && $user->can('manage-services');
    }

    public function view(User $user, ServiceType $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ServiceType $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ServiceType $record): bool
    {
        return $this->viewAny($user) && $record->canSafelyDelete();
    }
}
