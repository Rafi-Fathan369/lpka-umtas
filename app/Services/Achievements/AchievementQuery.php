<?php

namespace App\Services\Achievements;

use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementOption;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AchievementQuery
{
    /** @param array<string, mixed> $filters
     * @return Builder<Achievement>
     */
    public function records(User $actor, array $filters = []): Builder
    {
        Gate::forUser($actor)->authorize('viewAny', Achievement::class);
        $query = Achievement::query();
        if (($filters['deleted'] ?? '0') === '1') {
            Gate::forUser($actor)->authorize('viewDeleted', Achievement::class);
            $query->onlyTrashed();
        }
        if (app(AchievementAccess::class)->role($actor) === 'student') {
            $query->where(fn (Builder $q) => $q->where('owner_id', $actor->id)->orWhereHas('participants', fn (Builder $p) => $p->where('user_id', $actor->id)));
        }
        if (($filters['deleted'] ?? '0') === '1') {
            // Deleted historical records may have been archived before deletion.
        } elseif (($filters['archived'] ?? '0') === '1') {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }
        foreach (['year', 'status', 'level_id', 'category_id', 'rank_id', 'participation_id', 'academic_year_id', 'correction_required'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, $filters[$column]);
            }
        }
        foreach (['date_from' => '>=', 'date_to' => '<='] as $key => $operator) {
            if (filled($filters[$key] ?? null)) {
                $query->whereRaw('DATE(COALESCE(activity_date, certificate_date)) '.$operator.' ?', [$filters[$key]]);
            }
        }
        if (filled($filters['study_program'] ?? null)) {
            $query->whereHas('participants', fn (Builder $p) => $p->where('study_program', $filters['study_program']));
        }
        if (filled($filters['q'] ?? null)) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->where(fn (Builder $search) => $search->whereRaw("competition LIKE ? ESCAPE '!'", [$term])->orWhereRaw("organizer LIKE ? ESCAPE '!'", [$term])->orWhereHas('participants', fn (Builder $p) => $p->whereRaw("name LIKE ? ESCAPE '!'", [$term])->orWhereRaw("nim LIKE ? ESCAPE '!'", [$term])));
        }

        return $query;
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function page(User $actor, array $filters): array
    {
        $records = $this->withPoints($this->records($actor, $filters))->with(['participants', 'level', 'category', 'rank', 'participation', 'advisers', 'academicYear', 'deleter'])->latest('id')->paginate(20)->withQueryString();
        app(AchievementScoring::class)->annotate($records->getCollection());

        return [
            'records' => $records,
            'filters' => $filters,
            'options' => AchievementOption::orderBy('sort_order')->orderBy('id')->get()->groupBy('group'),
            'programs' => DB::table('achievement_participants')->whereIn('achievement_id', $this->records($actor)->select('achievements.id'))->distinct()->orderBy('study_program')->pluck('study_program'),
            'years' => $this->records($actor)->distinct()->orderByDesc('year')->pluck('year'),
            'stats' => $this->statistics($actor, $filters),
            'role' => app(AchievementAccess::class)->role($actor),
            'academicYears' => AchievementAcademicYear::orderByDesc('starts_on')->get(),
            'personal' => app(AchievementLeaderboard::class)->personal($actor),
            'pointSummary' => app(AchievementScoring::class)->summary($this->records($actor)),
        ];
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function statistics(User $actor, array $filters): array
    {
        $base = $this->records($actor, $filters)->toBase();
        $members = DB::table('achievement_participants as p')->whereIn('p.achievement_id', (clone $base)->select('achievements.id'));
        if (filled($filters['study_program'] ?? null)) {
            $members->where('p.study_program', $filters['study_program']);
        }
        $totals = (array) (clone $base)->selectRaw("COUNT(*) AS total, SUM(CASE WHEN status = 'VERIFIED' THEN 1 ELSE 0 END) AS verified, SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) AS pending")->first();
        foreach (['total', 'verified', 'pending'] as $key) {
            $totals[$key] = (int) ($totals[$key] ?? 0);
        }
        $totals['students'] = (clone $members)->distinct()->count('p.nim');
        $totals['corrections'] = (clone $base)->where('correction_required', true)->count();
        foreach (['individual' => ['participation_id', 'INDIVIDUAL'], 'group' => ['participation_id', 'GROUP'], 'national' => ['level_id', 'NATIONAL'], 'international' => ['level_id', 'INTERNATIONAL']] as $key => [$column, $classification]) {
            $totals[$key] = (clone $base)->join('achievement_options as o', 'o.id', '=', 'achievements.'.$column)->where('o.classification', $classification)->count();
        }
        $levels = $this->grouped($base, 'level_id');
        $uniqueLevels = (clone $members)->join('achievements as a', 'a.id', '=', 'p.achievement_id')
            ->select('a.level_id')->selectRaw('COUNT(DISTINCT p.nim) as students')->groupBy('a.level_id')->pluck('students', 'a.level_id');
        foreach ($levels as &$level) {
            $level['students'] = (int) ($uniqueLevels[$level['id']] ?? 0);
        }
        unset($level);
        $ranks = $this->rows((clone $base)->join('achievement_options as o', 'o.id', '=', 'achievements.rank_id')->selectRaw("o.code as label, COUNT(*) as total, SUM(CASE WHEN status = 'VERIFIED' THEN 1 ELSE 0 END) AS verified, SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) AS pending")->groupBy('o.code', 'o.sort_order')->orderBy('o.sort_order')->orderBy('o.code'));
        $years = $this->rows((clone $base)->selectRaw("year as label, COUNT(*) as total, SUM(CASE WHEN status = 'VERIFIED' THEN 1 ELSE 0 END) AS verified, SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) AS pending")->groupBy('year')->orderBy('year'));
        $programs = $this->rows((clone $members)->join('achievements as a', 'a.id', '=', 'p.achievement_id')->selectRaw("p.study_program as label, COUNT(DISTINCT a.id) as total, COUNT(DISTINCT CASE WHEN a.status = 'VERIFIED' THEN a.id END) AS verified, COUNT(DISTINCT CASE WHEN a.status = 'PENDING' THEN a.id END) AS pending")->groupBy('p.study_program')->orderByDesc('total')->orderBy('p.study_program'));

        $periods = $this->rows((clone $base)->join('achievement_academic_years as y', 'y.id', '=', 'achievements.academic_year_id')->selectRaw("y.name as label, COUNT(*) as total, SUM(CASE WHEN status = 'VERIFIED' THEN 1 ELSE 0 END) AS verified, SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) AS pending")->groupBy('y.id', 'y.name', 'y.starts_on')->orderBy('y.starts_on'));

        return ['totals' => $totals, 'levels' => $levels, 'categories' => $this->grouped($base, 'category_id'), 'ranks' => $ranks, 'years' => $years, 'academic_years' => $periods, 'programs' => $programs];
    }

    /** @return Collection<int, Achievement> */
    public function similar(Achievement $record, User $actor): Collection
    {
        return $this->records($actor)->whereKeyNot($record->id)->whereRaw('LOWER(competition) = ?', [mb_strtolower(trim($record->competition))])
            ->where('level_id', $record->getAttribute('level_id'))->where('rank_id', $record->getAttribute('rank_id'))
            ->when($record->activity_date || $record->certificate_date,
                fn (Builder $q) => $q->whereRaw('DATE(COALESCE(activity_date, certificate_date)) = ?', [$record->activity_date?->format('Y-m-d') ?? $record->certificate_date?->format('Y-m-d')]),
                fn (Builder $q) => $q->whereNull('activity_date')->whereNull('certificate_date'))
            ->whereHas('participants', fn (Builder $q) => $q->whereIn('nim', $record->participants->pluck('nim')))
            ->limit(10)->get(['achievements.*']);
    }

    /** @param Builder<Achievement> $query
     * @return Builder<Achievement>
     */
    public function withPoints(Builder $query): Builder
    {
        return $query->select('achievements.*')->selectSub(app(AchievementScoring::class)->current()->whereColumn('s.achievement_id', 'achievements.id')->selectRaw('MAX(s.points_cents)'), 'member_points_cents');
    }

    /** @return list<array<string, mixed>> */
    private function grouped(QueryBuilder $base, string $column): array
    {
        return $this->rows((clone $base)->join('achievement_options as o', 'o.id', '=', 'achievements.'.$column)->selectRaw("o.id, o.name as label, o.classification, COUNT(*) as total, SUM(CASE WHEN status = 'VERIFIED' THEN 1 ELSE 0 END) AS verified, SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) AS pending")->groupBy('o.id', 'o.name', 'o.classification', 'o.sort_order')->orderBy('o.sort_order')->orderBy('o.id'));
    }

    /** @return list<array<string, mixed>> */
    private function rows(QueryBuilder $query): array
    {
        $result = [];
        foreach ($query->get() as $row) {
            $data = (array) $row;
            foreach (['total', 'verified', 'pending'] as $key) {
                $data[$key] = (int) $data[$key];
            }

            $result[] = $data;
        }

        return $result;
    }
}
