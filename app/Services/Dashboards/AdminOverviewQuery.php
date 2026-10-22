<?php

namespace App\Services\Dashboards;

use App\Models\InternalTask;
use App\Models\ServiceType;
use App\Models\User;
use App\Services\InternalTasks\InternalTaskQuery;
use App\Services\ServiceMaster\ServiceManagementQuery;
use Illuminate\Support\Facades\Gate;

class AdminOverviewQuery
{
    /** @return array<string, int|null> */
    public function execute(User $actor): array
    {
        $services = Gate::forUser($actor)->allows('viewAny', ServiceType::class) ? app(ServiceManagementQuery::class)->summary() : null;

        return [
            'total_services' => $services['total'] ?? null,
            'active_services' => $services !== null ? ServiceType::active()->count() : null,
            'configuration' => $services['configuration'] ?? null,
            'users' => Gate::forUser($actor)->allows('viewAny', User::class) ? User::count() : null,
            'tasks' => Gate::forUser($actor)->allows('viewAny', InternalTask::class) ? app(InternalTaskQuery::class)->visibleTo($actor)
                ->whereIn('status', ['ASSIGNED', 'IN_PROGRESS', 'REVISION_REQUIRED', 'APPROVED', 'DELIVERED'])->count() : null,
        ];
    }
}
