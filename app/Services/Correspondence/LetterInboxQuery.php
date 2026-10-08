<?php

namespace App\Services\Correspondence;

use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class LetterInboxQuery
{
    /** @param array<string, mixed> $filters
     * @return LengthAwarePaginator<int, Submission>
     */
    public function execute(User $actor, array $filters): LengthAwarePaginator
    {
        $query = app(LetterAccess::class)->visibleTo($actor);
        if (! empty($filters['q'])) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->where(function (Builder $q) use ($pattern): void {
                $q->whereRaw("tracking_code LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("title LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("guest_name LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("submitter_label LIKE ? ESCAPE '!'", [$pattern]);
            });
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['category'])) {
            $query->whereHas('letterDetail', fn (Builder $q) => $q->where('category', $filters['category']));
        }
        if (! empty($filters['from'])) {
            $query->where('submitted_at', '>=', $filters['from'].' 00:00:00');
        }
        if (! empty($filters['to'])) {
            $query->where('submitted_at', '<=', $filters['to'].' 23:59:59');
        }

        $rows = $query->with(['serviceType', 'letterDetail.currentDisposition.recipient:id,name', 'letterDetail.currentDisposition.division:id,name'])->latest('submitted_at')->latest('id')->paginate(20)->withQueryString();
        foreach ($rows as $root) {
            $root->letterDetail?->setRelation('submission', $root);
        }

        return $rows;
    }
}
