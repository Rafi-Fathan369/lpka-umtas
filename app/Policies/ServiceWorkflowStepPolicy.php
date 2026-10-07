<?php

namespace App\Policies;

use App\Models\ServiceWorkflowStep;
use App\Models\User;

class ServiceWorkflowStepPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessApplication() && $user->hasRole('super_admin') && $user->can('manage-services');
    }

    public function view(User $user, ServiceWorkflowStep $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ServiceWorkflowStep $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ServiceWorkflowStep $record): bool
    {
        return $this->viewAny($user)
            && ! $record->serviceType->submissions()->whereIn('status', ['SUBMITTED', 'IN_REVIEW', 'REVISION_REQUIRED', 'REVISED'])->exists()
            && ! $record->currentSubmissions()->exists()
            && ! $record->approvals()->exists();
    }
}
