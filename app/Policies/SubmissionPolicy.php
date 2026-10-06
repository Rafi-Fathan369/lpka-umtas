<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    public function create(User $user): bool
    {
        return $user->canAccessApplication() && $user->hasRole('mahasiswa') && $user->can('create-submission');
    }

    public function viewAny(User $user): bool
    {
        return $this->create($user) && $user->can('view-submission');
    }

    public function view(User $user, Submission $submission): bool
    {
        if (! $user->canAccessApplication() || ! $user->can('view-submission')) {
            return false;
        }
        if ($user->hasRole('mahasiswa')) {
            return $submission->user_id === $user->id;
        }
        if ($user->hasRole('kepala_bagian')) {
            return $user->division_id === $submission->division_id;
        }

        // Confidential content is reserved for its applicant and responsible division head.
        return ! $submission->confidential() && $user->hasAnyRole(['super_admin', 'kepala_lpka']);
    }

    public function update(User $user, Submission $submission): bool
    {
        return $this->create($user) && $submission->user_id === $user->id && $submission->status === 'DRAFT';
    }

    public function delete(User $user, Submission $submission): bool
    {
        return false;
    }
}
