<?php

namespace App\Services\Achievements;

use App\Models\Achievement;
use App\Models\AchievementOption;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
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
        if (app(AchievementAccess::class)->role($actor) === 'student') {
            $query->where('owner_id', $actor->id);
        }
        if (($filters['archived'] ?? '0') === '1') {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }
        foreach (['year', 'status', 'level_id', 'category_id', 'rank_id', 'participation_id'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, $filters[$column]);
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
        return [
            'records' => $this->records($actor, $filters)->with(['participants', 'level', 'category', 'rank', 'participation', 'advisers'])->latest('id')->paginate(20)->withQueryString(),
            'filters' => $filters,
            'options' => AchievementOption::orderBy('sort_order')->orderBy('id')->get()->groupBy('group'),
            'programs' => DB::table('achievement_participants')->whereIn('achievement_id', $this->records($actor)->select('achievements.id'))->distinct()->orderBy('study_program')->pluck('study_program'),
            'years' => $this->records($actor)->distinct()->orderByDesc('year')->pluck('year'),
            'stats' => $this->statistics($actor, $filters),
            'role' => app(AchievementAccess::class)->role($actor),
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
        $ranks = $this->rows((clone $base)->join('achievement_options as o', 'o.id', '=', 'achievements.rank_id')->selectRaw("o.classification as label, COUNT(*) as total, SUM(CASE WHEN status = 'VERIFIED' THEN 1 ELSE 0 END) AS verified, SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) AS pending")->groupBy('o.classification')->orderBy('o.classification'));
        $years = $this->rows((clone $base)->selectRaw("year as label, COUNT(*) as total, SUM(CASE WHEN status = 'VERIFIED' THEN 1 ELSE 0 END) AS verified, SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) AS pending")->groupBy('year')->orderBy('year'));
        $programs = $this->rows((clone $members)->join('achievements as a', 'a.id', '=', 'p.achievement_id')->selectRaw("p.study_program as label, COUNT(DISTINCT a.id) as total, COUNT(DISTINCT CASE WHEN a.status = 'VERIFIED' THEN a.id END) AS verified, COUNT(DISTINCT CASE WHEN a.status = 'PENDING' THEN a.id END) AS pending")->groupBy('p.study_program')->orderByDesc('total')->orderBy('p.study_program'));

        return ['totals' => $totals, 'levels' => $levels, 'categories' => $this->grouped($base, 'category_id'), 'ranks' => $ranks, 'years' => $years, 'programs' => $programs];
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
