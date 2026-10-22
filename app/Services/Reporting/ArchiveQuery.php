<?php

namespace App\Services\Reporting;

use App\Models\Division;
use App\Models\ReportArchive;
use App\Models\ReportType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class ArchiveQuery
{
    public function __construct(private ReportAccess $access) {}

    /** @return Builder<ReportArchive> */
    public function visibleTo(User $user): Builder
    {
        $query = ReportArchive::query();
        if (! $this->access->archives($user)) {
            return $query->whereRaw('1 = 0');
        }

        return $this->access->divisionScoped($user) ? $query->where('division_id', $user->division_id) : $query;
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function execute(User $user, array $filters): array
    {
        Gate::forUser($user)->authorize('viewAny', ReportArchive::class);
        $query = $this->visibleTo($user);
        foreach (['division_id', 'report_type_id', 'year', 'reporting_period_type', 'is_active'] as $field) {
            if (isset($filters[$field]) && $filters[$field] !== '') {
                $query->where($field, $filters[$field]);
            }
        }
        if (! empty($filters['q'])) {
            $query->where(fn (Builder $q) => $q->where('title', 'like', '%'.$filters['q'].'%')->orWhere('document_number', 'like', '%'.$filters['q'].'%'));
        }

        return ['archives' => $query->with(['division:id,name', 'reportType:id,name', 'uploader:id,name'])->withMax('files', 'version')->latest('created_at')->latest('id')->paginate(20)->withQueryString(),
            'types' => ReportType::orderBy('name')->get(['id', 'name', 'is_active']), 'filters' => $filters,
            'divisions' => Division::query()->when($this->access->divisionScoped($user), fn (Builder $q) => $q->whereKey($user->division_id))->orderBy('name')->get(['id', 'name'])];
    }
}
