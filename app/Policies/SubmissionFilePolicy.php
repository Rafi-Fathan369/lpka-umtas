<?php

namespace App\Policies;

use App\Models\SubmissionFile;
use App\Models\User;

class SubmissionFilePolicy
{
    public function view(User $user, SubmissionFile $file): bool
    {
        return $user->can('view', $file->submission);
    }

    public function download(User $user, SubmissionFile $file): bool
    {
        return $this->view($user, $file);
    }

    public function delete(User $user, SubmissionFile $file): bool
    {
        return false;
    }
}
