<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;
use App\Services\Correspondence\LetterAccess;

class SubmissionPolicy
{
    private const REVIEWABLE_STATUSES = ['SUBMITTED', 'IN_REVIEW', 'REVISED'];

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
        if ($submission->submission_method->value !== 'INTERNAL') {
            return false;
        }
        if ($submission->isLetter()) {
            return app(LetterAccess::class)->view($user, $submission);
        }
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
        return $submission->submission_method->value === 'INTERNAL' && ! $submission->isLetter() && $this->create($user) && $submission->user_id === $user->id && $submission->status === 'DRAFT';
    }

    public function delete(User $user, Submission $submission): bool
    {
        return false;
    }

    public function reviewAny(User $user): bool
    {
        return $user->canAccessApplication() && (
            ($user->hasRole('super_admin') && $user->can('verify-submission'))
            || ($user->hasRole('kepala_bagian') && $user->can('review-division-submission'))
            || ($user->hasRole('kepala_lpka') && $user->can('approve-head-submission'))
        );
    }

    public function actOnCurrentStep(User $user, Submission $submission): bool
    {
        if ($submission->isLetter()) {
            return false;
        }
        $step = $submission->currentWorkflowStep;
        if (! $this->reviewAny($user) || ! $step || ! in_array($submission->status, self::REVIEWABLE_STATUSES, true) || ! $this->view($user, $submission)) {
            return false;
        }

        return $this->hasStepRole($user, $submission, $step->role_key);
    }

    public function verify(User $user, Submission $submission): bool
    {
        return $user->can('verify-submission') && $user->hasRole('super_admin')
            && in_array($submission->status, self::REVIEWABLE_STATUSES, true) && $submission->currentWorkflowStep?->role_key === 'super_admin'
            && ! $submission->confidential() && $this->actOnCurrentStep($user, $submission);
    }

    public function approveCurrentStep(User $user, Submission $submission): bool
    {
        $step = $submission->currentWorkflowStep;
        if (! $step || ! $this->actOnCurrentStep($user, $submission)) {
            return false;
        }

        return match ($step->role_key) {
            'super_admin' => $this->verify($user, $submission),
            'kepala_bagian' => $user->hasRole('kepala_bagian') && $user->division_id === $submission->division_id && $user->can('review-division-submission'),
            'kepala_lpka' => $user->hasRole('kepala_lpka') && $user->can('approve-head-submission'),
            default => false,
        };
    }

    public function requestRevision(User $user, Submission $submission): bool
    {
        return $user->can('request-revision') && $this->actOnCurrentStep($user, $submission);
    }

    public function reject(User $user, Submission $submission): bool
    {
        return $user->can('reject-submission') && $this->actOnCurrentStep($user, $submission);
    }

    public function uploadRevision(User $user, Submission $submission): bool
    {
        return $submission->submission_method->value === 'INTERNAL' && ! $submission->isLetter() && $user->canAccessApplication() && $user->hasRole('mahasiswa') && $user->can('view-submission')
            && $submission->user_id === $user->id && $submission->status === 'REVISION_REQUIRED'
            && $submission->approvals()->where('decision', 'revision_requested')->exists();
    }

    /** @return list<string> */
    public function reviewableRoleKeys(User $user): array
    {
        $roles = [];
        if ($user->hasRole('super_admin') && $user->can('verify-submission')) {
            $roles[] = 'super_admin';
        }
        if ($user->hasRole('kepala_bagian') && $user->can('review-division-submission')) {
            $roles[] = 'kepala_bagian';
        }
        if ($user->hasRole('kepala_lpka') && $user->can('approve-head-submission')) {
            $roles[] = 'kepala_lpka';
        }

        return $user->canAccessApplication() ? $roles : [];
    }

    private function hasStepRole(User $user, Submission $submission, string $role): bool
    {
        if (! $user->hasRole($role)) {
            return false;
        }
        if ($submission->confidential() && $role !== 'kepala_bagian') {
            return false;
        }

        return $role !== 'kepala_bagian' || $user->division_id === $submission->division_id;
    }
}
