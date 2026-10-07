<?php

namespace App\Services\Reporting;

use App\Models\Division;
use App\Models\Questionnaire;
use App\Models\QuestionnaireResponse;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\SubmissionApproval;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Gate;

class ReportStatisticsQuery
{
    public function __construct(private ReportAccess $access) {}

    /** @param array<string, mixed> $filters
     * @return Builder<Submission>
     */
    public function submissions(User $user, array $filters = []): Builder
    {
        Gate::forUser($user)->authorize('viewSystemReports');
        $query = Submission::where('submissions.status', '!=', 'DRAFT');
        if ($this->access->divisionScoped($user)) {
            $query->where('submissions.division_id', $user->division_id);
        }
        foreach (['division_id', 'service_type_id', 'status'] as $key) {
            if (! empty($filters[$key])) {
                $query->where('submissions.'.$key, $filters[$key]);
            }
        }

        // A named service filter must not disclose confidential snapshots through totals or decisions.
        return empty($filters['service_type_id']) ? $query : $this->ordinary($query);
    }

    /** @param Builder<Submission> $query
     * @return Builder<Submission>
     */
    private function ordinary(Builder $query): Builder
    {
        return $query->where('submissions.is_confidential', false)->whereHas('serviceType', fn (Builder $q) => $q->where('is_confidential', false));
    }

    /** @return Collection<int, ServiceType> */
    public function filterServices(User $user): Collection
    {
        return ServiceType::whereIn('id', $this->ordinary($this->submissions($user))->select('service_type_id'))->orderBy('name')->get(['id', 'name']);
    }

    /** @param array<string, mixed> $filters
     * @return Builder<Submission>
     */
    public function periodSubmissions(User $user, array $filters): Builder
    {
        return $this->submissions($user, $filters)->whereBetween('submissions.submitted_at', [$filters['date_from'].' 00:00:00', $filters['date_to'].' 23:59:59']);
    }

    /** @param array<string, mixed> $filters */
    public function breakdown(User $user, array $filters, string $dimension): QueryBuilder
    {
        $base = $this->periodSubmissions($user, $filters);
        $service = $dimension === 'service';
        if ($service) {
            $base = $this->ordinary($base);
        }
        $table = $service ? 'service_types' : 'divisions';
        $fk = $service ? 'service_type_id' : 'division_id';

        return $base->toBase()->join($table, $table.'.id', '=', 'submissions.'.$fk)->select($table.'.id', $table.'.name')
            ->selectRaw('COUNT(*) AS total')->groupBy($table.'.id', $table.'.name')->orderBy($table.'.name');
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function execute(User $user, array $filters): array
    {
        $base = $this->periodSubmissions($user, $filters);
        $statuses = (clone $base)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        // Decision volume uses decided_at, independently of when the request was submitted.
        $decisions = SubmissionApproval::whereIn('submission_id', $this->submissions($user, $filters)->select('id'))
            ->whereBetween('decided_at', [$filters['date_from'].' 00:00:00', $filters['date_to'].' 23:59:59'])
            ->selectRaw('decision, COUNT(*) AS total')->groupBy('decision')->pluck('total', 'decision');
        $questionnairesAllowed = ! $this->access->divisionScoped($user) && Gate::forUser($user)->allows('viewAny', Questionnaire::class);
        // Questionnaires have no division ownership. Never include them in a division-filtered report.
        $questionnairesAllowed = $questionnairesAllowed && empty($filters['division_id']) && empty($filters['service_type_id']) && empty($filters['status']);

        return ['filters' => $filters, 'total' => (int) $statuses->sum(), 'statuses' => $statuses, 'decisions' => $decisions,
            'months' => (clone $base)->selectRaw('SUBSTR(submitted_at, 1, 7) AS month, COUNT(*) AS total')->groupBy('month')->orderBy('month')->get(),
            'divisions' => Division::query()->when($this->access->divisionScoped($user), fn (Builder $q) => $q->whereKey($user->division_id))->orderBy('name')->get(['id', 'name', 'code']),
            'services' => $this->filterServices($user),
            'divisionCounts' => $this->breakdown($user, $filters, 'division')->paginate(20, ['*'], 'divisions_page')->withQueryString(),
            'serviceCounts' => $this->breakdown($user, $filters, 'service')->paginate(20, ['*'], 'services_page')->withQueryString(),
            'questionnaireTotals' => $questionnairesAllowed ? ['active' => Questionnaire::available()->count(),
                'responses' => QuestionnaireResponse::whereBetween('submitted_at', [$filters['date_from'].' 00:00:00', $filters['date_to'].' 23:59:59'])->count()] : null];
    }
}
