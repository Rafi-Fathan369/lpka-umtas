<?php

namespace App\Services\Achievements;

use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use stdClass;

class AchievementLeaderboard
{
    /** Internal authorized projection of the existing ranking, independent of list pagination.
     * @return list<array{name: string, points_cents: int, position: int}>
     */
    public function dashboardTop(User $actor, AchievementAcademicYear $period): array
    {
        Gate::forUser($actor)->authorize('viewAny', Achievement::class);
        abort_unless(in_array(app(AchievementAccess::class)->role($actor), ['admin', 'pmb', 'head'], true), 403);

        $rows = [];
        foreach ($this->ranked($period)->orderByDesc('total_cents')->orderBy('user_id')->limit(5)->get() as $row) {
            $rows[] = ['name' => is_string($row->name) && trim($row->name) !== '' ? $row->name : 'Mahasiswa',
                'points_cents' => (int) $row->total_cents, 'position' => (int) $row->position];
        }

        return $rows;
    }

    public function ranked(AchievementAcademicYear $period, ?string $program = null): Builder
    {
        return DB::query()->fromSub($this->accountTotals($period, $program), 'totals')->select('totals.*')->selectRaw('RANK() OVER (ORDER BY total_cents DESC) AS position');
    }

    private function accountTotals(AchievementAcademicYear $period, ?string $program = null): Builder
    {
        return app(AchievementScoring::class)->current()->join('users as u', 'u.id', '=', 's.user_id')
            ->where('s.academic_year_id', $period->id)->where('u.is_active', true)->whereNull('u.deleted_at')->whereNotNull('u.email_verified_at')
            ->whereExists(fn (Builder $q) => $q->selectRaw('1')->from('model_has_roles as mr')->join('roles as r', 'r.id', '=', 'mr.role_id')
                ->whereColumn('mr.model_id', 'u.id')->where('mr.model_type', User::class)->where('r.name', 'mahasiswa'))
            ->whereRaw('(SELECT COUNT(*) FROM model_has_roles mr WHERE mr.model_id = u.id AND mr.model_type = ?) = 1', [User::class])
            ->when(filled($program), fn (Builder $q) => $q->where('s.study_program', $program))
            ->select('u.id as user_id', 'u.name', 'u.study_program')->selectRaw('SUM(s.points_cents) AS total_cents, COUNT(DISTINCT s.achievement_id) AS achievements')
            ->groupBy('u.id', 'u.name', 'u.study_program');
    }

    /** Include verified historical participants without inventing accounts or account ownership.
     * Existing account eligibility and all internal rankings remain unchanged.
     */
    private function publicTotals(AchievementAcademicYear $period): Builder
    {
        $historical = app(AchievementScoring::class)->current()
            ->where('s.academic_year_id', $period->id)->whereNull('s.user_id')
            ->whereExists(fn (Builder $q) => $q->selectRaw('1')->from('achievement_participants as p')
                ->whereColumn('p.achievement_id', 's.achievement_id')->whereColumn('p.nim', 's.participant_nim')->whereNull('p.user_id'))
            // A matching account requires the existing explicit staff link. It must
            // not reappear as historical data when inactive, deleted or ineligible.
            ->whereNotExists(fn (Builder $q) => $q->selectRaw('1')->from('users as candidate')
                ->whereRaw('UPPER(REPLACE(TRIM(candidate.nim), ?, ?)) = s.participant_nim', [' ', '']))
            ->select('s.participant_nim')->selectRaw('MAX(s.id) AS identity_id, SUM(s.points_cents) AS total_cents, COUNT(DISTINCT s.achievement_id) AS achievements')
            ->groupBy('s.participant_nim');
        $historicalTotals = DB::query()->fromSub($historical, 'history')
            ->join('achievement_scores as identity', 'identity.id', '=', 'history.identity_id')
            ->selectRaw('NULL AS user_id, identity.participant_name AS name, identity.study_program, history.total_cents, history.achievements, history.participant_nim AS historical_key');

        return $this->accountTotals($period)->selectRaw('NULL AS historical_key')->unionAll($historicalTotals);
    }

    private function publicRanked(AchievementAcademicYear $period): Builder
    {
        return DB::query()->fromSub($this->publicTotals($period), 'totals')
            ->select('totals.*')->selectRaw('RANK() OVER (ORDER BY total_cents DESC) AS position');
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function page(User $actor, array $filters = []): array
    {
        Gate::forUser($actor)->authorize('viewAny', Achievement::class);
        $period = ! empty($filters['academic_year_id']) ? AchievementAcademicYear::whereKey($filters['academic_year_id'])->firstOrFail() : AchievementAcademicYear::where('is_active', true)->first();
        $student = app(AchievementAccess::class)->role($actor) === 'student';
        $query = $period ? DB::query()->fromSub($this->ranked($period, $student ? null : ($filters['study_program'] ?? null)), 'ranked') : DB::query()->from('users')->selectRaw('id as user_id, name, 0 as total_cents, 0 as achievements, 0 as position')->whereRaw('1 = 0');
        $mine = $period ? DB::query()->fromSub($this->ranked($period), 'ranked')->where('user_id', $actor->id)->first() : null;
        if ($student && ! $period?->student_publication) {
            $query->whereRaw('1 = 0');
        }
        $rows = $query->orderByDesc('total_cents')->orderBy('user_id')->paginate(20)->withQueryString();
        // No hidden identifiers or private fields are sent in the student projection.
        $rows->through(function (stdClass $row) use ($student, $period): array {
            $name = ! $student || $period?->identity_mode === 'NAME' ? $row->name : $this->alias($period, $row);

            return ['name' => $name, 'points_cents' => (int) $row->total_cents, 'achievements' => (int) $row->achievements, 'position' => (int) $row->position];
        });

        return ['leaderboard' => $rows, 'leaderboardPeriod' => $period, 'myRank' => $mine];
    }

    /** @return array<string, mixed> */
    public function personal(User $actor): array
    {
        Gate::forUser($actor)->authorize('viewAny', Achievement::class);
        $period = AchievementAcademicYear::where('is_active', true)->first();
        $mine = $period ? DB::query()->fromSub($this->ranked($period), 'ranked')->where('user_id', $actor->id)->first() : null;

        return ['period' => $period, 'cents' => (int) ($mine->total_cents ?? 0), 'rank' => $mine->position ?? null];
    }

    /** Own university rank, using the public cohort without publishing other identities.
     * @return array<string, mixed>
     */
    public function personalUniversity(User $actor): array
    {
        Gate::forUser($actor)->authorize('viewAny', Achievement::class);
        abort_unless(app(AchievementAccess::class)->role($actor) === 'student', 403);
        $period = AchievementAcademicYear::with('policy')->where('is_active', true)->first();
        $ready = $period?->policy?->status === 'ACTIVE'
            && app(AchievementScoring::class)->effective($period->policy)
            && in_array($period->policy->group_method, ['FULL', 'SPLIT'], true);
        $mine = $ready ? DB::query()->fromSub($this->publicRanked($period), 'ranked')->where('user_id', $actor->id)->first() : null;

        return ['period' => $period, 'cents' => (int) ($mine->total_cents ?? 0),
            'rank' => $mine && (int) $mine->total_cents > 0 ? (int) $mine->position : null];
    }

    /** Public projection only: never return a User, evidence, NIM or internal ID.
     * @return array<string, mixed>
     */
    public function forPublic(?int $yearId = null, bool $preview = false, int $page = 1, ?User $viewer = null): array
    {
        $period = $yearId !== null ? AchievementAcademicYear::with('policy')->whereKey($yearId)->firstOrFail() : AchievementAcademicYear::with('policy')->where('is_active', true)->first();
        $visible = $period->public_publication ?? true;
        $ready = $visible && $period?->policy?->status === 'ACTIVE'
            && app(AchievementScoring::class)->effective($period->policy)
            && in_array($period->policy->group_method, ['FULL', 'SPLIT'], true);
        $names = $period?->getAttribute('public_identity_mode') === 'NAME';
        $project = fn (stdClass $row): array => ['name' => $names && filled($row->name) ? $row->name : 'Peserta Peringkat '.(int) $row->position,
            'study_program' => $names && filled($row->study_program) ? $row->study_program : null, 'points_cents' => (int) $row->total_cents,
            'achievements' => (int) $row->achievements, 'position' => (int) $row->position];
        $rows = null;
        $top = [];
        $total = 0;
        $currentViewer = $viewer && ! $preview && $visible ? User::find($viewer->id) : null;
        $personal = $currentViewer && app(AchievementAccess::class)->role($currentViewer) === 'student';
        $mine = $personal ? ['position' => null, 'points_cents' => 0] : null;
        if ($ready) {
            $query = DB::query()->fromSub($this->publicRanked($period), 'ranked')->orderByDesc('total_cents')->orderBy('user_id')->orderBy('historical_key');
            if ($preview) {
                $top = $query->limit(3)->get()->map($project)->values()->all();
            } else {
                $total = (clone $query)->reorder()->count();
                $top = (clone $query)->limit(3)->get()->map($project)->values()->all();
                $rows = new LengthAwarePaginator((clone $query)->offset(3 + (max(1, $page) - 1) * 20)->limit(20)->get(), max(0, $total - 3), 20, max(1, $page), [
                    'path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => 'prestasi_page',
                ]);
                $rows->appends(['academic_year_id' => $period->id])->fragment('division-achievements');
                $rows->through($project);
                if ($personal) {
                    $own = (clone $query)->where('user_id', $currentViewer->id)->first();
                    $mine = $own ? ['position' => (int) $own->position, 'points_cents' => (int) $own->total_cents] : ['position' => null, 'points_cents' => 0];
                }
            }
        }

        return ['period' => $period ? ['id' => $period->id, 'name' => PublicAchievementDisplay::year($period->name)] : null, 'ready' => $ready, 'visible' => $visible, 'names_published' => $names,
            'top' => $top, 'rows' => $rows, 'participants_total' => $total, 'mine' => $mine,
            'scope' => 'university', 'scope_label' => 'Universitas',
            'periods' => $preview ? [] : AchievementAcademicYear::where('public_publication', true)->orderByDesc('starts_on')->get(['id', 'name'])->map(fn ($year) => ['id' => $year->id, 'name' => PublicAchievementDisplay::year($year->name)])->all(),
            'stats' => $visible && ! $preview && $period ? $this->publicStatistics($period) : null];
    }

    private function alias(?AchievementAcademicYear $period, stdClass $row): string
    {
        return 'Mahasiswa '.strtoupper(substr(hash_hmac('sha256', $period?->id.':'.$row->user_id, (string) config('app.key')), 0, 8));
    }

    /** Counts events once and participants by normalized NIM, independently of account linking.
     * @return array<string, int>
     */
    private function publicStatistics(AchievementAcademicYear $period): array
    {
        $verified = Achievement::where('status', 'VERIFIED')->whereNull('archived_at')->where('correction_required', false)->where('academic_year_id', $period->id);
        $counts = (clone $verified)->join('achievement_options as level', 'level.id', '=', 'achievements.level_id')
            ->selectRaw("COUNT(*) AS total, SUM(CASE WHEN level.code = 'NATIONAL' THEN 1 ELSE 0 END) AS national, SUM(CASE WHEN level.code = 'INTERNATIONAL' THEN 1 ELSE 0 END) AS international")->toBase()->first();

        return ['total' => (int) ($counts->total ?? 0), 'national' => (int) ($counts->national ?? 0), 'international' => (int) ($counts->international ?? 0),
            'students' => DB::table('achievement_participants')->whereIn('achievement_id', $verified->select('achievements.id'))->distinct()->count('nim')];
    }
}
