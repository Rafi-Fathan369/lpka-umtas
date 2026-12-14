<?php

namespace App\Services\Dashboards;

use App\Models\AchievementAcademicYear;
use App\Models\Division;
use App\Models\InternalTask;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\Achievements\AchievementAccess;
use App\Services\Achievements\AchievementLeaderboard;
use App\Services\Achievements\AchievementQuery;
use App\Services\Achievements\AchievementScoring;
use App\Services\Correspondence\LetterAccess;
use App\Services\InternalTasks\InternalTaskQuery;
use App\Services\Submissions\SubmissionAccessQuery;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use stdClass;

class DashboardAnalyticsQuery
{
    public const STATUSES = ['SUBMITTED' => 'Menunggu pemeriksaan', 'IN_REVIEW' => 'Dalam peninjauan', 'REVISED' => 'Revisi dikirim', 'REVISION_REQUIRED' => 'Perlu revisi', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak', 'COMPLETED' => 'Selesai'];

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function execute(User $actor, string $role, array $input): array
    {
        Gate::forUser($actor)->authorize('viewDashboard', User::class);
        abort_unless(in_array($role, ['super_admin', 'kepala_bagian', 'kepala_lpka'], true), 403);
        $actualRole = collect(['mahasiswa', 'kepala_bagian', 'super_admin', 'kepala_lpka'])->first(fn ($candidate) => $actor->hasRole($candidate));
        abort_unless($role === $actualRole, 403);
        [$from, $to] = $this->dates($input);
        $filters = [...$input, 'period' => $input['period'] ?? '6', 'date_from' => $from->toDateString(), 'date_to' => $to->toDateString()];
        if ($role === 'kepala_bagian') {
            $filters['division_id'] = $actor->division_id;
        }
        $base = Submission::operational()->where('submissions.status', '!=', 'DRAFT');
        foreach (['division_id', 'service_type_id', 'status'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $base->where('submissions.'.$column, $filters[$column]);
            }
        }
        // Institution-wide confidential counts have no identifying drill-down or named-service filter.
        if ($role !== 'kepala_bagian' && filled($filters['service_type_id'] ?? null)) {
            $this->ordinary($base);
        }
        $this->timestampRange($base, 'submissions.submitted_at', $from, $to);
        $totals = (clone $base)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')->map(fn ($n) => (int) $n)->all();
        $total = array_sum($totals);
        $completed = $totals['COMPLETED'] ?? 0;
        $access = app(SubmissionAccessQuery::class);
        $queue = $access->workflowQueue($actor)->whereIn('submissions.id', (clone $base)->select('submissions.id'));
        $queueCount = (clone $queue)->count();
        $visible = $access->visibleTo($actor)->whereIn('submissions.id', (clone $base)->select('submissions.id'));
        $actions = [];
        foreach ((clone $queue)->oldest('submitted_at')->orderBy('id')->limit(4)->get(['id', 'title', 'status']) as $row) {
            $actions[] = ['label' => $row->title, 'kind' => 'Menunggu pemeriksaan Anda', 'status' => self::STATUSES[$row->status], 'url' => route('submissions.show', $row)];
        }
        $charts = [];
        $months = $this->monthCounts(clone $base, 'submissions.submitted_at', $from, $to);
        $charts[] = $this->chart('submissions', 'Tren pengajuan bulanan', 'Tanggal pengiriman · WIB', $role === 'kepala_lpka' ? 'line' : 'bar', array_column($months, 'label'), [['label' => 'Pengajuan', 'values' => array_column($months, 'total')]]);
        $statusKeys = array_keys(array_filter($totals));
        $charts[] = $this->chart('statuses', 'Distribusi status', 'Status saat ini dari pengajuan dalam periode', 'doughnut', array_map(fn ($key) => self::STATUSES[$key] ?? $key, $statusKeys), [['label' => 'Pengajuan', 'values' => array_map(fn ($key) => $totals[$key], $statusKeys), 'keys' => $statusKeys]]);
        if ($role === 'kepala_bagian') {
            $finished = (clone $base)->where('status', 'COMPLETED')->whereNotNull('completed_at');
            $completionMonths = $this->monthCounts(clone $finished, 'submissions.completed_at', $from, $to);
            $charts[] = $this->chart('completions', 'Perkembangan penyelesaian', 'Tanggal selesai · kohor pengajuan terpilih', 'line', array_column($completionMonths, 'label'), [['label' => 'Selesai', 'values' => array_column($completionMonths, 'total')]]);
            $services = (clone $base)->join('service_types as s', 's.id', '=', 'submissions.service_type_id')->select('s.name')->selectRaw('COUNT(*) AS total')->groupBy('s.id', 's.name')->orderByDesc('total')->orderBy('s.name')->limit(8)->toBase()->get();
            $charts[] = $this->chart('services', 'Layanan paling banyak digunakan', 'Delapan layanan teratas di bagian Anda', 'bar', $this->labels($services), [['label' => 'Pengajuan', 'values' => $services->pluck('total')->map(fn ($n) => (int) $n)->all()]], true);
            // Equivalent aggregate expressions for the two supported databases, without loading source rows.
            $driver = DB::connection()->getDriverName();
            $durationSql = $driver === 'sqlite' ? '(julianday(completed_at) - julianday(submitted_at))' : 'TIMESTAMPDIFF(SECOND, submitted_at, completed_at) / 86400.0';
            $duration = (clone $finished)->whereColumn('completed_at', '>=', 'submitted_at')->selectRaw('AVG('.$durationSql.') AS days')->toBase()->first();
            $thisMonth = CarbonImmutable::now('Asia/Jakarta')->startOfMonth();
            $monthCount = (clone $base)->where('submitted_at', '>=', $thisMonth->setTimezone(config('app.timezone'))->toDateTimeString())->where('submitted_at', '<', $thisMonth->addMonth()->setTimezone(config('app.timezone'))->toDateTimeString())->count();
            $cards = [$this->card('total', 'Total pengajuan divisi', $total, 'blue', 'files'), $this->card('queue', 'Menunggu tinjauan', $queueCount, 'orange', 'bell'), $this->card('revision', 'Perlu revisi', $totals['REVISION_REQUIRED'] ?? 0, 'red', 'undo'), $this->card('completed', 'Selesai diproses', $completed, 'green', 'check'), $this->card('month', 'Aktivitas bulan ini', $monthCount, 'purple', 'calendar'), $this->card('duration', 'Rata-rata penyelesaian', isset($duration->days) ? number_format((float) $duration->days, 1, ',', '.').' hari' : '—', 'cyan', 'workflow')];
        } else {
            $divisions = (clone $base)->leftJoin('divisions as d', 'd.id', '=', 'submissions.division_id')->select('d.id', 'd.name')->selectRaw("COUNT(*) AS total, SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) AS completed, SUM(CASE WHEN status IN ('REVISION_REQUIRED', 'REJECTED') THEN 1 ELSE 0 END) AS problems, SUM(CASE WHEN status IN ('SUBMITTED', 'IN_REVIEW', 'REVISED') THEN 1 ELSE 0 END) AS pending")->groupBy('d.id', 'd.name')->orderBy('d.name')->toBase()->get();
            $charts[] = $this->chart('divisions', $role === 'kepala_lpka' ? 'Performa bagian' : 'Aktivitas layanan per bagian', 'Kohor pengajuan · status saat ini', 'bar', $this->labels($divisions, 'Tingkat lembaga'), [
                ['label' => 'Selesai', 'color' => 'green', 'values' => $divisions->map(fn ($d) => (int) $d->completed)->all()],
                ['label' => 'Perlu revisi / ditolak', 'color' => 'red', 'values' => $divisions->map(fn ($d) => (int) $d->problems)->all()],
                ['label' => 'Dalam proses', 'color' => 'orange', 'values' => $divisions->map(fn ($d) => (int) $d->pending)->all()],
                ['label' => 'Disetujui', 'color' => 'blue', 'values' => $divisions->map(fn ($d) => (int) $d->total - (int) $d->completed - (int) $d->problems - (int) $d->pending)->all()],
            ], false, $role === 'super_admin');
            $cards = [$this->card('total', 'Total pengajuan', $total, 'blue', 'files'), $this->card('queue', $role === 'kepala_lpka' ? 'Menunggu keputusan' : 'Menunggu tindakan', $queueCount, 'orange', 'bell'), $this->card('revision', 'Perlu revisi', $totals['REVISION_REQUIRED'] ?? 0, 'red', 'undo'), $this->card('completed', 'Pengajuan selesai', $completed, 'green', 'check')];
        }

        $achievement = $this->achievements($actor, $role, $filters, $charts, $actions);
        $letters = app(LetterAccess::class)->visibleTo($actor)->operational()->whereIn('submissions.id', (clone $base)->select('submissions.id'));
        $letterWaiting = (clone $letters)->whereNotIn('status', ['COMPLETED', 'REJECTED'])->whereHas('letterDetail.currentDisposition', fn (Builder $q) => $q->whereNull('handled_at'))->count();
        if ($role === 'kepala_lpka') {
            $counts = [(clone $letters)->whereDoesntHave('letterDetail.currentDisposition')->count(), $letterWaiting,
                (clone $letters)->where(fn (Builder $q) => $q->where('status', 'COMPLETED')->orWhereHas('letterDetail.currentDisposition', fn (Builder $d) => $d->whereNotNull('handled_at')))->count()];
            $charts[] = $this->chart('letters', 'Status disposisi surat', 'Hanya surat yang dapat Anda akses', 'bar', ['Belum didisposisi', 'Perlu tindak lanjut', 'Ditangani / selesai'], [['label' => 'Surat', 'values' => $counts]], true);
            $cards = [$cards[0], $cards[3], $cards[1], $this->card('verified', 'Prestasi terverifikasi', $achievement['verified'] ?? '—', 'purple', 'trophy'), $this->card('letters', 'Surat perlu tindak lanjut', $letterWaiting, 'red', 'send'), $this->card('rate', 'Tingkat penyelesaian', $total ? number_format($completed / $total * 100, 1, ',', '.').'%' : '—', 'cyan', 'check')];
        } elseif ($role === 'super_admin') {
            $cards[] = $this->card('achievements', 'Total prestasi tercatat', $achievement['total'] ?? '—', 'purple', 'trophy');
            $cards[] = $this->card('verified', 'Prestasi terverifikasi', $achievement['verified'] ?? '—', 'cyan', 'check');
        }
        $letterActions = (clone $letters)->whereNotIn('status', ['COMPLETED', 'REJECTED']);
        if (! app(LetterAccess::class)->manage($actor)) {
            $letterActions->whereHas('letterDetail.currentDisposition', fn (Builder $q) => $q->whereNull('handled_at'));
        }
        foreach ($letterActions->oldest('submitted_at')->limit(3)->get(['id', 'title', 'status']) as $letter) {
            $actions[] = ['label' => $letter->title, 'kind' => 'Persuratan', 'status' => self::STATUSES[$letter->status] ?? $letter->status, 'url' => route('correspondence.show', $letter)];
        }
        // Internal tasks have no division/service/status relationship; never imply those filters apply.
        if (empty($filters['division_id']) && empty($filters['service_type_id']) && empty($filters['status']) && Gate::forUser($actor)->allows('viewAny', InternalTask::class)) {
            $tasks = app(InternalTaskQuery::class)->visibleTo($actor)->where('status', '!=', 'COMPLETED');
            $this->timestampRange($tasks, 'created_at', $from, $to);
            foreach ($tasks->oldest('id')->limit(3)->get(['id', 'title', 'status']) as $task) {
                $actions[] = ['label' => $task->getAttribute('title'), 'kind' => 'Instruksi internal', 'status' => 'Tindak lanjut', 'url' => route('internal-tasks.show', $task)];
            }
        }
        // Recent authorized records remain accessible without filling the page with management tables.
        $recent = (clone $visible)->latest('submitted_at')->orderByDesc('id')->limit(4)->get(['id', 'title', 'status', 'form_profile'])->map(fn ($row) => ['label' => $row->title, 'status' => self::STATUSES[$row->status] ?? $row->status, 'url' => $row->isLetter() ? route('correspondence.show', $row) : route('submissions.show', $row)])->all();
        $serviceOptions = ServiceType::where(function (Builder $services) use ($actor, $role, $access): void {
            $services->whereIn('id', $access->visibleTo($actor)->select('service_type_id'))
                ->orWhere(function (Builder $active) use ($actor, $role): void {
                    $active->where('is_active', true);
                    if ($role === 'kepala_bagian') {
                        $active->where('division_id', $actor->division_id);
                    } else {
                        $active->where('is_confidential', false);
                    }
                });
        })->orderBy('name')->get(['id', 'name'])->toArray();

        $from->locale('id');
        $to->locale('id');

        return ['role' => $role, 'scope' => $role === 'kepala_bagian' ? $actor->division?->name : 'Seluruh bagian', 'filters' => $filters,
            'periodLabel' => $from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y'),
            'cards' => $cards, 'charts' => $charts, 'actions' => $actions, 'recent' => $recent, 'totals' => $totals, 'achievements' => $achievement,
            'options' => ['divisions' => Division::query()->when($role === 'kepala_bagian', fn (Builder $q) => $q->whereKey($actor->division_id))->orderBy('name')->get(['id', 'name'])->toArray(), 'services' => $serviceOptions,
                'academicYears' => $achievement !== null ? AchievementAcademicYear::orderByDesc('starts_on')->get(['id', 'name'])->toArray() : []]];
    }

    /** @param array<string, mixed> $input
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function dates(array $input): array
    {
        if (($input['period'] ?? '') === 'custom') {
            return [CarbonImmutable::parse($input['date_from'], 'Asia/Jakarta')->startOfDay(), CarbonImmutable::parse($input['date_to'], 'Asia/Jakarta')->startOfDay()];
        }
        $now = CarbonImmutable::now('Asia/Jakarta');
        $last = CarbonImmutable::create((int) ($input['year'] ?? $now->year), (int) ($input['month'] ?? $now->month), 1, 0, 0, 0, 'Asia/Jakarta');
        $months = ($input['period'] ?? '6') === 'month' ? 1 : (int) ($input['period'] ?? 6);

        return [$last->subMonths($months - 1), $last->endOfMonth()->startOfDay()];
    }

    /** @param Builder<Submission> $query
     * @return Builder<Submission>
     */
    private function ordinary(Builder $query): Builder
    {
        return $query->where('submissions.is_confidential', false)->whereHas('serviceType', fn (Builder $q) => $q->where('is_confidential', false));
    }

    /** @template T of \Illuminate\Database\Eloquent\Model
     * @param  Builder<T>  $query
     * @param  literal-string  $column
     */
    private function timestampRange(Builder $query, string $column, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $query->where($column, '>=', $from->setTimezone(config('app.timezone'))->toDateTimeString())->where($column, '<', $to->addDay()->setTimezone(config('app.timezone'))->toDateTimeString());
    }

    /** @template T of \Illuminate\Database\Eloquent\Model
     * @param  Builder<T>  $query
     * @param  literal-string  $column
     * @return list<array{label: string, total: int, verified: int}>
     */
    private function monthCounts(Builder $query, string $column, CarbonImmutable $from, CarbonImmutable $to, bool $achievement = false): array
    {
        $cases = [];
        $bindings = [];
        $labels = [];
        for ($month = $from->startOfMonth(); $month <= $to; $month = $month->addMonth()) {
            $key = $month->format('Y-m');
            $cases[] = 'WHEN '.$column.' >= ? AND '.$column.' < ? THEN ?';
            $bindings[] = $achievement ? $month->toDateString() : $month->setTimezone(config('app.timezone'))->toDateTimeString();
            $bindings[] = $achievement ? $month->addMonth()->toDateString() : $month->addMonth()->setTimezone(config('app.timezone'))->toDateTimeString();
            $bindings[] = $key;
            $month->locale('id');
            $labels[$key] = $month->translatedFormat('M Y');
        }
        $extra = $achievement ? ", SUM(CASE WHEN status = 'VERIFIED' THEN 1 ELSE 0 END) AS verified" : ', 0 AS verified';
        $counts = $query->toBase()->selectRaw('CASE '.implode(' ', $cases).' END AS bucket, COUNT(*) AS total'.$extra, $bindings)->groupBy('bucket')->get()->keyBy('bucket');
        $rows = [];
        foreach ($labels as $key => $label) {
            $rows[] = ['label' => $label, 'total' => (int) ($counts[$key]->total ?? 0), 'verified' => (int) ($counts[$key]->verified ?? 0)];
        }

        return $rows;
    }

    /** @param array<string, mixed> $filters
     * @param  list<array<string, mixed>>  $charts
     * @param  list<array<string, mixed>>  $actions
     * @return array<string, mixed>|null
     */
    private function achievements(User $actor, string $role, array &$filters, array &$charts, array &$actions): ?array
    {
        $access = app(AchievementAccess::class)->role($actor);
        if (! in_array($access, ['admin', 'pmb', 'head'], true)) {
            return null;
        }
        $period = filled($filters['academic_year_id'] ?? null) ? AchievementAcademicYear::whereKey($filters['academic_year_id'])->firstOrFail() : AchievementAcademicYear::where('is_active', true)->first();
        $filters['academic_year_id'] = $period?->id;
        // Calendar filters describe submissions; achievements use their independent institutional academic year.
        $query = app(AchievementQuery::class)->records($actor, ['status' => $filters['achievement_status'] ?? null]);
        if ($period) {
            // Legacy unassigned rows may predate calendar setup. Count dates in that calendar
            // without assigning a period, changing points, or moving an explicitly assigned row.
            $query->where(fn (Builder $q) => $q->where('academic_year_id', $period->id)
                ->orWhere(fn (Builder $legacy) => $legacy->whereNull('academic_year_id')->whereRaw('COALESCE(activity_date, certificate_date) BETWEEN ? AND ?', [$period->starts_on->toDateString(), $period->ends_on->toDateString()])));
        } else {
            $query->whereRaw('1=0');
        }
        $total = (clone $query)->count();
        $verified = (clone $query)->where('status', 'VERIFIED')->count();
        $pending = (clone $query)->where('status', 'PENDING')->count();
        $levels = (clone $query)->join('achievement_options as o', 'o.id', '=', 'achievements.level_id')->when($role === 'kepala_lpka', fn (Builder $q) => $q->where('status', 'VERIFIED'))->select('o.name')->selectRaw('COUNT(*) AS total')->groupBy('o.id', 'o.name', 'o.sort_order')->orderBy('o.sort_order')->toBase()->get();
        $charts[] = $this->chart('achievement-levels', 'Prestasi berdasarkan tingkatan', $period->name ?? 'Tahun ajaran belum diatur', 'bar', $this->labels($levels), [['label' => $role === 'kepala_lpka' ? 'Terverifikasi' : 'Prestasi tercatat', 'color' => 'purple', 'values' => $levels->pluck('total')->map(fn ($n) => (int) $n)->all()]], true);
        if ($period) {
            $trend = $this->monthCounts(clone $query, 'COALESCE(activity_date, certificate_date)', $period->starts_on->setTimezone('Asia/Jakarta'), $period->ends_on->setTimezone('Asia/Jakarta'), true);
            $charts[] = $this->chart('achievement-trend', 'Tren prestasi mahasiswa', 'Tanggal perolehan / sertifikat · '.$period->name, 'line', array_column($trend, 'label'), [['label' => 'Tercatat', 'color' => 'purple', 'values' => array_column($trend, 'total')], ['label' => 'Terverifikasi', 'color' => 'green', 'values' => array_column($trend, 'verified')]]);
        }
        $top = $period ? app(AchievementLeaderboard::class)->dashboardTop($actor, $period) : [];
        $charts[] = $this->chart('ranking', 'Top 5 mahasiswa berprestasi', 'Poin resmi tahun ajaran · tidak dipengaruhi filter status / layanan', 'bar', array_column($top, 'name'), [['label' => 'Poin', 'color' => 'purple', 'values' => array_map(fn ($row) => $row['points_cents'] / 100, $top)]], true);
        if (in_array($access, ['admin', 'pmb'], true)) {
            foreach ((clone $query)->where('status', 'PENDING')->oldest('id')->limit(3)->get(['id', 'competition']) as $row) {
                $actions[] = ['label' => $row->competition, 'kind' => 'Prestasi Menunggu Verifikasi', 'status' => 'Belum diverifikasi', 'url' => route('achievements.show', $row)];
            }
        }
        $missing = (clone $query)->where('status', 'VERIFIED')->whereNotIn('achievements.id', app(AchievementScoring::class)->current()->select('s.achievement_id'))->exists();

        return ['total' => $total, 'verified' => $verified, 'pending' => $pending, 'period' => $period?->name, 'missingPoints' => $missing, 'ranking' => $top];
    }

    /** @return array<string, mixed> */
    private function card(string $id, string $label, int|string $value, string $color, string $icon): array
    {
        return compact('id', 'label', 'value', 'color', 'icon');
    }

    /** Normalize grouped SQL labels without treating aggregate rows as Eloquent resources.
     * @param  Collection<int, stdClass>  $rows
     * @return list<string>
     */
    private function labels(Collection $rows, string $fallback = 'Tanpa nama'): array
    {
        $labels = [];
        foreach ($rows as $row) {
            $labels[] = is_string($row->name) && trim($row->name) !== '' ? $row->name : $fallback;
        }

        return $labels;
    }

    /** @param list<string> $labels
     * @param  list<array<string, mixed>>  $series
     * @return array<string, mixed>
     */
    private function chart(string $id, string $title, string $subtitle, string $type, array $labels, array $series, bool $horizontal = false, bool $stacked = false): array
    {
        return compact('id', 'title', 'subtitle', 'type', 'labels', 'series', 'horizontal', 'stacked');
    }
}
