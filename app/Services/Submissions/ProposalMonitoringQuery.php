<?php

namespace App\Services\Submissions;

use App\Models\ProposalFollowUp;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ProposalMonitoringQuery
{
    /** @return Builder<ProposalFollowUp> */
    public function visibleTo(User $actor): Builder
    {
        return ProposalFollowUp::whereIn('proposal_id', app(SubmissionAccessQuery::class)->visibleTo($actor)->select('submissions.id'));
    }

    /** @param Builder<ProposalFollowUp> $query
     * @return Builder<ProposalFollowUp>
     */
    public function filter(Builder $query, string $stage): Builder
    {
        return match ($stage) {
            'approved' => $query->whereHas('proposal', fn (Builder $root) => $root->where('status', 'APPROVED')),
            'confirmation' => $query->whereHas('proposal', fn (Builder $root) => $root->where('status', 'APPROVED'))->whereIn('confirmation_status', ['WAITING', 'CORRECTION']),
            'verification' => $query->where('confirmation_status', 'PENDING'),
            'upload' => $query->where('confirmation_status', 'VERIFIED')->whereNull('lpj_submission_id'),
            'due_soon' => $query->whereNull('lpj_submission_id')->whereBetween('due_at', [now(), now()->addDays(2)]),
            'late' => $query->where(fn (Builder $late) => $late->where(fn (Builder $missing) => $missing->whereNull('lpj_submission_id')->where('due_at', '<', now()))->orWhereHas('lpj', fn (Builder $lpj) => $lpj->whereColumn('submitted_at', '>', 'proposal_follow_ups.due_at'))),
            'review' => $query->whereHas('lpj', fn (Builder $lpj) => $lpj->whereIn('status', ['SUBMITTED', 'IN_REVIEW', 'REVISED', 'REVISION_REQUIRED'])),
            'complete' => $query->whereHas('lpj', fn (Builder $lpj) => $lpj->where('status', 'COMPLETED')),
            default => $query,
        };
    }
}
