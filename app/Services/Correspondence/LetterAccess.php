<?php

namespace App\Services\Correspondence;

use App\Models\LetterDetail;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class LetterAccess
{
    public function inbox(User $actor): bool
    {
        if (! $actor->canAccessApplication() || ! $actor->hasVerifiedEmail() || $actor->hasRole('mahasiswa') || ! $actor->can('view-submission')) {
            return false;
        }
        if ($actor->hasRole('kepala_bagian')) {
            return $actor->can('review-division-submission');
        }
        if ($actor->hasRole('super_admin')) {
            return $actor->can('verify-submission');
        }

        return $actor->hasRole('kepala_lpka') && $actor->can('approve-head-submission');
    }

    public function manage(User $actor): bool
    {
        return $this->inbox($actor) && $actor->hasRole('super_admin') && ! $actor->hasRole('kepala_bagian');
    }

    public function view(User $actor, Submission $root): bool
    {
        if (! $root->isLetter() || ! $this->inbox($actor) || ! $root->letterDetail) {
            return false;
        }
        if ($this->manage($actor)) {
            return ! $root->confidential();
        }
        $letter = $root->letterDetail;
        $disposition = $letter->currentDisposition;
        if (! $disposition || $disposition->recipient_id !== $actor->id || ! $disposition->is_active) {
            return false;
        }
        if ($actor->hasRole('kepala_bagian')) {
            return $disposition->recipient_role === 'kepala_bagian' && $disposition->division_id === $actor->division_id && $letter->assigned_division_id === $actor->division_id;
        }

        return $actor->hasRole('kepala_lpka') && $disposition->recipient_role === 'kepala_lpka' && $disposition->division_id === null && $letter->assigned_division_id === null && ! $root->confidential();
    }

    public function assigned(User $actor, LetterDetail $letter): bool
    {
        return $this->view($actor, $letter->submission) && $letter->currentDisposition?->recipient_id === $actor->id;
    }

    /** @return Builder<Submission> */
    public function visibleTo(User $actor): Builder
    {
        $query = Submission::where('form_profile', 'CORRESPONDENCE')->whereHas('letterDetail');
        if (! $this->inbox($actor)) {
            return $query->whereRaw('1=0');
        }
        if (! $actor->hasRole('kepala_bagian')) {
            $query->where('is_confidential', false)->whereHas('serviceType', fn (Builder $q) => $q->where('is_confidential', false));
        }
        if ($this->manage($actor)) {
            return $query;
        }
        $head = $actor->hasRole('kepala_bagian');

        return $query->whereHas('letterDetail', function (Builder $details) use ($actor, $head): void {
            $details->where('assigned_division_id', $head ? $actor->division_id : null)->whereHas('currentDisposition', function (Builder $assignment) use ($actor, $head): void {
                $assignment->where('recipient_id', $actor->id)->where('recipient_role', $head ? 'kepala_bagian' : 'kepala_lpka')->where('division_id', $head ? $actor->division_id : null);
            });
        });
    }
}
