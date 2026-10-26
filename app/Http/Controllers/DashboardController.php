<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardRequest;
use App\Models\User;
use App\Services\Dashboards\DashboardQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(DashboardRequest $request, DashboardQuery $query): View|JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        if ($request->expectsJson()) {
            abort_if($user->hasRole('mahasiswa'), 403);
        }
        $data = $query->forUser($user, $request->validated());

        return $request->expectsJson()
            ? response()->json([...$data['analytics'], 'html' => view('dashboards.analytics-content', $data)->render()])
            : view('dashboard', $data);
    }
}
