<?php

namespace App\Services\Dashboards;

use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\SubmissionHistory;
use App\Models\User;
use App\Services\Submissions\SubmissionAccessQuery;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use stdClass;

class DashboardQuery
{
    private const WORKFLOW_EVENTS = ['SUBMITTED', 'ADMIN_VERIFIED', 'REVISION_REQUESTED', 'REVISION_UPLOADED', 'REVISED', 'APPROVED', 'REJECTED', 'COMPLETED'];

    public function __construct(private SubmissionAccessQuery $access) {}

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function forUser(User $user, array $filters = []): array
    {
        Gate::forUser($user)->authorize('viewDashboard', User::class);
        $role = $this->role($user);
        if ($role === 'mahasiswa') {
            return ['role' => $role, 'studentDashboard' => app(StudentAchievementDashboard::class)->forUser($user)];
        }
        $student = $role === 'mahasiswa';
        $institution = in_array($role, ['super_admin', 'kepala_lpka'], true);
        $aggregate = Submission::operational();
        if ($student) {
            $aggregate->where('submissions.user_id', $user->id);
        } else {
            $aggregate->where('submissions.status', '!=', 'DRAFT');
            if ($role === 'kepala_bagian') {
                $aggregate->where('submissions.division_id', $user->division_id);
            }
        }

        $totals = [];
        foreach ((clone $aggregate)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status') as $status => $count) {
            $totals[$status] = (int) $count;
        }
        $queue = $this->access->workflowQueue($user);
        $queueCount = $student ? 0 : (clone $queue)->count();
        $metrics = [
            'total' => array_sum($totals),
            'submitted' => $totals['SUBMITTED'] ?? 0,
            'in_review' => ($totals['IN_REVIEW'] ?? 0) + ($totals['REVISED'] ?? 0),
            'in_process' => ($totals['SUBMITTED'] ?? 0) + ($totals['IN_REVIEW'] ?? 0) + ($totals['REVISED'] ?? 0) + ($totals['APPROVED'] ?? 0),
            'revision_required' => $totals['REVISION_REQUIRED'] ?? 0,
            'completed' => $totals['COMPLETED'] ?? 0,
            'rejected' => $totals['REJECTED'] ?? 0,
            'queue' => $queueCount,
        ];
        $visible = $this->access->visibleTo($user);
        if (! $student) {
            $visible->where('status', '!=', 'DRAFT');
        }
        $recent = clone $visible;
        if (! empty($filters['status'])) {
            $recent->where('status', $filters['status']);
        }
        if (! empty($filters['service_type_id'])) {
            $recent->where('service_type_id', $filters['service_type_id']);
        }

        return [
            'role' => $role,
            'division' => $role === 'kepala_bagian' ? $user->division : null,
            'metrics' => $metrics,
            'adminOverview' => $role === 'super_admin' ? app(AdminOverviewQuery::class)->execute($user) : null,
            'filters' => $filters,
            'recentSubmissions' => $recent->with(['serviceType:id,name', 'division:id,name', 'currentWorkflowStep:id,name'])
                ->latest('created_at')->orderByDesc('id')->paginate(8, ['id', 'service_type_id', 'division_id', 'current_workflow_step_id', 'tracking_code', 'title', 'status', 'submitted_at', 'created_at'], 'submissions_page')->withQueryString(),
            'filterServices' => ServiceType::whereIn('id', (clone $visible)->select('service_type_id'))->orderBy('name')->get(['id', 'name']),
            'queue' => $student ? null : $queue->with(['serviceType:id,name', 'currentWorkflowStep:id,name'])->orderBy('submitted_at')->orderBy('id')
                ->paginate(5, ['id', 'service_type_id', 'current_workflow_step_id', 'title', 'tracking_code', 'status', 'submitted_at', 'created_at'], 'queue_page')->withQueryString(),
            'notifications' => $student ? $user->notifications()->whereIn('data->submission_id', (clone $visible)->select('id'))
                ->latest()->paginate(5, ['id', 'data', 'read_at', 'created_at'], 'notifications_page')->withQueryString() : null,
            'activity' => $student ? null : SubmissionHistory::whereIn('submission_id', (clone $visible)->select('id'))->whereIn('action', self::WORKFLOW_EVENTS)
                ->with('submission:id,title,tracking_code')->latest('created_at')->orderByDesc('id')
                ->paginate(5, ['id', 'submission_id', 'action', 'created_at'], 'activity_page')->withQueryString(),
            'divisionCounts' => $institution ? $this->breakdown(clone $aggregate, 'division') : null,
            'serviceCounts' => $student ? null : $this->breakdown(clone $aggregate, 'service'),
            'monthlyTrend' => $role === 'kepala_lpka' ? $this->monthlyTrend(clone $aggregate) : [],
        ];
    }

    private function role(User $user): string
    {
        foreach (['mahasiswa', 'kepala_bagian', 'super_admin', 'kepala_lpka'] as $role) {
            if ($user->hasRole($role)) {
                return $role;
            }
        }

        throw new AuthorizationException;
    }

    /** @param Builder<Submission> $query
     * @return LengthAwarePaginator<int, stdClass>
     */
    private function breakdown(Builder $query, string $dimension): LengthAwarePaginator
    {
        $table = $dimension === 'division' ? 'divisions' : 'service_types';
        $foreignKey = $dimension === 'division' ? 'division_id' : 'service_type_id';

        return $query->toBase()->join($table, $table.'.id', '=', 'submissions.'.$foreignKey)
            ->select([$table.'.id', $table.'.name', $table.'.code'])->selectRaw('COUNT(*) AS total')
            ->groupBy($table.'.id', $table.'.name', $table.'.code')->orderByDesc('total')->orderBy($table.'.name')
            ->paginate(10, ['*'], $dimension === 'division' ? 'divisions_page' : 'services_page')->withQueryString();
    }

    /** @param Builder<Submission> $query
     * @return list<array{label: string, total: int}>
     */
    private function monthlyTrend(Builder $query): array
    {
        $first = now()->startOfMonth()->subMonths(5);
        $counts = $query->where('submitted_at', '>=', $first)->where('submitted_at', '<', $first->addMonths(6))
            ->selectRaw('SUBSTR(submitted_at, 1, 7) AS month, COUNT(*) AS total')->groupBy('month')->pluck('total', 'month');
        $trend = [];
        for ($offset = 0; $offset < 6; $offset++) {
            $month = $first->addMonths($offset);
            $month->locale('id');
            $trend[] = ['label' => $month->translatedFormat('M Y'), 'total' => (int) ($counts[$month->format('Y-m')] ?? 0)];
        }

        return $trend;
    }
}
