<?php

namespace App\Services\Dashboards;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

class DashboardQuery
{
    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function forUser(User $user, array $filters = []): array
    {
        Gate::forUser($user)->authorize('viewDashboard', User::class);
        foreach (['mahasiswa', 'kepala_bagian', 'super_admin', 'kepala_lpka'] as $role) {
            if ($user->hasRole($role)) {
                return $role === 'mahasiswa'
                    ? ['role' => $role, 'studentDashboard' => app(StudentAchievementDashboard::class)->forUser($user)]
                    : ['role' => $role, 'analytics' => app(DashboardAnalyticsQuery::class)->execute($user, $role, $filters)];
            }
        }
        throw new AuthorizationException;
    }
}
