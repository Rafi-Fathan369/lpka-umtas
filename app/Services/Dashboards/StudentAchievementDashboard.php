<?php

namespace App\Services\Dashboards;

use App\Models\Achievement;
use App\Models\Division;
use App\Models\User;
use App\Services\Achievements\AchievementAccess;
use App\Services\Achievements\AchievementLeaderboard;
use App\Services\Achievements\AchievementQuery;
use App\Services\Achievements\AchievementScoring;
use App\Services\PublicWebsite\PublicSiteQuery;
use Illuminate\Support\Facades\Gate;

class StudentAchievementDashboard
{
    /** Read-only projection; ownership and explicit group links come from the existing query.
     * @return array<string, mixed>
     */
    public function forUser(User $actor): array
    {
        $services = app(PublicSiteQuery::class)->studentServices();
        if (app(AchievementAccess::class)->role($actor) !== 'student') {
            return ['available' => false, 'services' => $services];
        }
        Gate::forUser($actor)->authorize('viewAny', Achievement::class);
        $query = app(AchievementQuery::class)->records($actor);
        $counts = (clone $query)->selectRaw("COUNT(*) AS total, SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) AS pending, SUM(CASE WHEN status = 'VERIFIED' THEN 1 ELSE 0 END) AS verified, SUM(CASE WHEN correction_required = 1 THEN 1 ELSE 0 END) AS corrections")->toBase()->first();
        $stats = [];
        foreach (['total', 'pending', 'verified', 'corrections'] as $key) {
            $stats[$key] = (int) ($counts->$key ?? 0);
        }
        $personal = app(AchievementLeaderboard::class)->personalUniversity($actor);
        $period = $personal['period'];
        $verifiedInPeriod = $period ? (clone $query)->where('academic_year_id', $period->id)->where('status', 'VERIFIED')->count() : 0;
        $scored = app(AchievementScoring::class)->current()->where('s.user_id', $actor->id);
        $recent = (clone $query)->select('achievements.*')->selectSub((clone $scored)->whereColumn('s.achievement_id', 'achievements.id')->selectRaw('MAX(s.points_cents)'), 'own_points_cents')
            ->with(['level', 'rank'])->latest('id')->limit(5)->get();
        $corrections = (clone $query)->where('correction_required', true)->with(['histories' => fn ($history) => $history->whereIn('event', ['NOTE', 'REOPEN'])
            ->select(['id', 'achievement_id', 'event', 'reason', 'revision'])->limit(1)])->latest('updated_at')->orderByDesc('id')->limit(3)->get();
        $division = $period?->public_publication ? Division::active()->where('code', 'PMB')->value('slug') : null;

        return ['available' => true, 'stats' => $stats, 'personal' => $personal, 'verifiedInPeriod' => $verifiedInPeriod, 'services' => $services,
            'recent' => $recent, 'corrections' => $corrections,
            'leaderboardUrl' => $division ? route('public.division', ['slug' => $division, 'academic_year_id' => $period->id]).'#division-achievements' : null];
    }
}
