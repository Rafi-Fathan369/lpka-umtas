<?php

namespace App\Policies;

use App\Enums\ServiceFormProfile;
use App\Models\Submission;
use App\Models\SubmissionOutputFile;
use App\Models\User;

class SubmissionOutputFilePolicy
{
    public function create(User $user, Submission $submission): bool
    {
        return $user->canAccessApplication() && $user->hasRole('super_admin') && ! $user->hasAnyRole(['mahasiswa', 'kepala_bagian'])
            && $user->can('verify-submission') && $submission->form_profile === ServiceFormProfile::ORMAWA_SK
            && $submission->status === 'COMPLETED' && $user->can('view', $submission);
    }

    public function download(User $user, SubmissionOutputFile $file): bool
    {
        $root = $file->submission;
        if ($root->status !== 'COMPLETED' || $root->form_profile !== ServiceFormProfile::ORMAWA_SK || ! $user->can('view', $root)) {
            return false;
        }
        if ($user->hasRole('mahasiswa')) {
            return $file->is_current && $file->is_released && $root->user_id === $user->id;
        }

        return $user->hasAnyRole(['super_admin', 'kepala_bagian', 'kepala_lpka']);
    }

    public function release(User $user, SubmissionOutputFile $file): bool
    {
        return $file->is_current && $this->create($user, $file->submission);
    }
}
