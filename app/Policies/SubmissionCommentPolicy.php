<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\SubmissionComment;
use App\Models\User;

class SubmissionCommentPolicy
{
    public function create(User $user, Submission $submission): bool
    {
        return $user->can('view', $submission);
    }

    public function internal(User $user, Submission $submission): bool
    {
        return ! $user->hasRole('mahasiswa') && $user->hasAnyRole(['super_admin', 'kepala_bagian', 'kepala_lpka']) && $this->create($user, $submission);
    }

    public function view(User $user, SubmissionComment $comment): bool
    {
        return $user->can('view', $comment->submission) && ($comment->visibility === 'APPLICANT' || $this->internal($user, $comment->submission));
    }

    public function update(User $user, SubmissionComment $comment): bool
    {
        return false;
    }

    public function delete(User $user, SubmissionComment $comment): bool
    {
        return false;
    }
}
