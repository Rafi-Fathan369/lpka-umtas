<?php

namespace App\Services\InternalTasks;

use App\Models\InternalTask;
use App\Models\OutgoingDocumentEntry;
use App\Models\User;
use App\Policies\InternalTaskPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

class InternalTaskQuery
{
    /** @return Builder<InternalTask> */
    public function visibleTo(User $actor): Builder
    {
        Gate::forUser($actor)->authorize('viewAny', InternalTask::class);

        return InternalTask::where(app(InternalTaskPolicy::class)->reviewer($actor) ? 'issued_by' : 'assigned_to', $actor->id);
    }

    /** @return Collection<int, User> */
    public function assignees(): Collection
    {
        return User::role('super_admin')->permission('verify-submission')->permission('view-submission')->where('is_active', true)->whereNotNull('email_verified_at')
            ->whereDoesntHave('roles', fn (Builder $q) => $q->whereIn('name', ['mahasiswa', 'kepala_bagian', 'kepala_lpka']))->orderBy('name')->get(['id', 'name']);
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function execute(User $actor, array $filters): array
    {
        $query = $this->visibleTo($actor);
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['title'])) {
            $query->whereRaw("title LIKE ? ESCAPE '!'", [$this->pattern($filters['title'])]);
        }

        return ['tasks' => $query->with(['issuer:id,name', 'assignee:id,name'])->latest('id')->paginate(20)->withQueryString(), 'filters' => $filters];
    }

    /** @param array<string, mixed> $filters
     * @return LengthAwarePaginator<int, OutgoingDocumentEntry>
     */
    public function outgoing(User $actor, array $filters): LengthAwarePaginator
    {
        $roots = $this->visibleTo($actor)->where('status', 'COMPLETED')->select('internal_tasks.id');
        $query = OutgoingDocumentEntry::whereIn('internal_task_id', $roots);
        if ((! empty($filters['kind']) && $filters['kind'] !== 'SURAT_KELUAR') || ! empty($filters['ormawa_id']) || ! empty($filters['submitter']) || ! empty($filters['division_id']) || (isset($filters['is_active']) && ! $filters['is_active'])) {
            $query->whereRaw('1=0');
        }
        if (! empty($filters['year'])) {
            $query->whereYear('created_at', $filters['year']);
        }
        if (! empty($filters['title'])) {
            $query->whereHas('task', fn (Builder $q) => $q->whereRaw("title LIKE ? ESCAPE '!'", [$this->pattern($filters['title'])]));
        }
        if (! empty($filters['q'])) {
            $pattern = $this->pattern($filters['q']);
            $query->whereHas('task', fn (Builder $task) => $task->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("destination_office LIKE ? ESCAPE '!'", [$pattern]));
        }
        if (($filters['status'] ?? '') === 'APPROVED') {
            $query->whereRaw('1=0');
        }

        return $query->with(['task.issuer:id,name', 'task.assignee:id,name', 'approvedFile'])->latest('id')->paginate(20, ['*'], 'outgoing_page')->withQueryString();
    }

    private function pattern(string $input): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $input).'%';
    }
}
