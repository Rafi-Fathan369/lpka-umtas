<?php

namespace App\Services\Correspondence;

use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\SubmissionAccessQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class LetterRequestQuery
{
    /** @param array<string, mixed> $filters
     * @return LengthAwarePaginator<int, Submission>
     */
    public function execute(User $actor, array $filters): LengthAwarePaginator
    {
        $access = app(SubmissionAccessQuery::class);
        $query = ($filters['scope'] ?? '') === 'queue' ? $access->workflowQueue($actor) : $access->visibleTo($actor);
        $query->where('form_profile', 'STANDARD')->where('status', '!=', 'DRAFT')
            ->where(fn (Builder $letter) => $letter->where('requires_letter_type', true)->orWhereNotNull('letter_type')
                ->orWhereHas('serviceType', fn (Builder $service) => $service->where('collect_letter_type', true)));
        if (! empty($filters['q'])) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->where(fn (Builder $search) => $search->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("tracking_code LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("guest_name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('user', fn (Builder $user) => $user->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])));
        }
        foreach (['status', 'letter_type'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (! empty($filters['from'])) {
            $query->where('submitted_at', '>=', $filters['from'].' 00:00:00');
        }
        if (! empty($filters['to'])) {
            $query->where('submitted_at', '<=', $filters['to'].' 23:59:59');
        }

        return $query->with(['serviceType', 'division', 'currentWorkflowStep', 'user:id,name'])
            ->latest('submitted_at')->latest('id')->paginate(20)->withQueryString();
    }
}
