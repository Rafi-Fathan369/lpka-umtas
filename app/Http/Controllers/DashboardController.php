<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardRequest;
use App\Models\User;
use App\Services\Dashboards\DashboardQuery;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardRequest $request, DashboardQuery $query): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('dashboard', $query->forUser($user, $request->validated()));
    }
}
