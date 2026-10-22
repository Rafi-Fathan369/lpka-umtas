<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardRequest;
use App\Models\Submission;
use App\Models\User;
use App\Services\Dashboards\DashboardQuery;
use App\Services\Submissions\ProposalMonitoringQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __invoke(DashboardRequest $request, DashboardQuery $query): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $proposalSummary = null;
        if (Gate::allows('monitorProposals', Submission::class) || Gate::allows('viewAny', Submission::class)) {
            $monitor = app(ProposalMonitoringQuery::class);
            $base = $monitor->visibleTo($user);
            $proposalSummary = ['total' => (clone $base)->count(), 'late' => $monitor->filter(clone $base, 'late')->count(), 'pending' => $monitor->filter(clone $base, 'verification')->count()];
        }

        return view('dashboard', $query->forUser($user, $request->validated()) + ['proposalSummary' => $proposalSummary]);
    }
}
