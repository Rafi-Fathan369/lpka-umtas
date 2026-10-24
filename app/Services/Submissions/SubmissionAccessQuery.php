<?php

namespace App\Services\Submissions;

use App\Models\Submission;
use App\Models\User;
use App\Policies\SubmissionPolicy;
use App\Services\Correspondence\LetterAccess;
use Illuminate\Database\Eloquent\Builder;

class SubmissionAccessQuery
{
    public function __construct(private SubmissionPolicy $policy) {}

    /** @return Builder<Submission> */
    public function visibleTo(User $user): Builder
    {
        $ordinary = $this->ordinaryVisibleTo($user)->where('form_profile', '!=', 'CORRESPONDENCE')->select('submissions.id');
        $letters = app(LetterAccess::class)->visibleTo($user)->select('submissions.id');

        return Submission::operational()->where(fn (Builder $query) => $query->whereIn('id', $ordinary)->orWhereIn('id', $letters));
    }

    /** @return Builder<Submission> */
    private function ordinaryVisibleTo(User $user): Builder
    {
        $query = Submission::query();
        if (! $user->canAccessApplication() || ! $user->can('view-submission')) {
            return $query->whereRaw('1 = 0');
        }
        // Match SubmissionPolicy::view precedence for accounts with multiple roles.
        if ($user->hasRole('mahasiswa')) {
            return $query->where('user_id', $user->id);
        }
        if ($user->hasRole('kepala_bagian')) {
            return $query->where('division_id', $user->division_id);
        }
        if ($user->hasAnyRole(['super_admin', 'kepala_lpka'])) {
            return $query->where('is_confidential', false)
                ->whereHas('serviceType', fn (Builder $service) => $service->where('is_confidential', false));
        }

        return $query->whereRaw('1 = 0');
    }

    /** @return Builder<Submission> */
    public function workflowQueue(User $user): Builder
    {
        $query = $this->visibleTo($user)->where('form_profile', '!=', 'CORRESPONDENCE');
        $roles = $this->policy->reviewableRoleKeys($user);
        if (! $this->policy->reviewAny($user) || $roles === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('status', ['SUBMITTED', 'IN_REVIEW', 'REVISED'])
            ->where(function (Builder $candidates) use ($roles, $user): void {
                foreach ($roles as $role) {
                    $candidates->orWhere(function (Builder $candidate) use ($role, $user): void {
                        $candidate->whereHas('currentWorkflowStep', fn (Builder $step) => $step->where('role_key', $role)->whereColumn('service_type_id', 'submissions.service_type_id'));
                        if ($role === 'kepala_bagian') {
                            $candidate->where('division_id', $user->division_id);
                        } else {
                            $candidate->where('is_confidential', false)
                                ->whereHas('serviceType', fn (Builder $service) => $service->where('is_confidential', false));
                        }
                    });
                }
            });
    }
}
