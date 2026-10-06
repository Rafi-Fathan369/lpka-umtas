<?php

namespace App\Policies;

use App\Models\ServiceRequirement;
use App\Models\User;

class ServiceRequirementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessApplication() && $user->hasRole('super_admin') && $user->can('manage-services');
    }

    public function view(User $user, ServiceRequirement $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ServiceRequirement $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ServiceRequirement $record): bool
    {
        return $this->viewAny($user) && ! $record->submissionFiles()->exists();
    }
}
