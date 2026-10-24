<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardRequest;
use App\Models\Achievement;
use App\Models\User;
use App\Services\Achievements\AchievementAccess;
use App\Services\Achievements\AchievementLeaderboard;
use App\Services\Achievements\AchievementQuery;
use App\Services\Achievements\AchievementScoring;
use App\Services\Dashboards\DashboardQuery;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardRequest $request, DashboardQuery $query): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $data = $query->forUser($user, $request->validated());
        $data['achievementOverview'] = null;
        if ($data['role'] !== 'mahasiswa' && $user->can('viewAny', Achievement::class)) {
            $achievements = app(AchievementQuery::class);
            $data['achievementOverview'] = ['role' => app(AchievementAccess::class)->role($user), 'stats' => $achievements->statistics($user, []),
                'personal' => app(AchievementLeaderboard::class)->personal($user),
                'pointSummary' => app(AchievementScoring::class)->summary($achievements->records($user)),
                'pending' => $achievements->records($user, ['status' => 'PENDING'])->with(['participants', 'level'])->oldest('id')->limit(5)->get(),
                ...app(AchievementLeaderboard::class)->page($user)];
        }

        return view('dashboard', $data);
    }
}
