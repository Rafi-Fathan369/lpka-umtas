<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\SubmissionApproval;
use App\Models\User;

class SubmissionApprovalPolicy
{
    public function viewAny(User $user, Submission $submission): bool
    {
        return $user->can('view', $submission) && ! $user->hasRole('mahasiswa');
    }

    public function view(User $user, SubmissionApproval $approval): bool
    {
        return $user->can('view', $approval->submission) && ! $user->hasRole('mahasiswa');
    }

    public function update(User $user, SubmissionApproval $approval): bool
    {
        return false;
    }

    public function delete(User $user, SubmissionApproval $approval): bool
    {
        return false;
    }
}
