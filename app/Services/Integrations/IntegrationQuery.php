<?php

namespace App\Services\Integrations;

use App\Models\IntegrationLog;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class IntegrationQuery
{
    public function __construct(private IntegrationRegistry $registry) {}

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function execute(User $user, array $filters): array
    {
        Gate::forUser($user)->authorize('viewAny', IntegrationLog::class);
        $query = IntegrationLog::query();
        foreach (['integration', 'status', 'operation'] as $key) {
            if (! empty($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }
        if (! empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from'].' 00:00:00');
        }
        if (! empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to'].' 23:59:59');
        }
        $states = [];
        foreach (array_keys(IntegrationRegistry::NAMES) as $key) {
            $states[] = ['state' => $this->registry->state($key),
                'last' => IntegrationLog::where('integration', $key)->latest('id')->first(),
                'lastFailure' => IntegrationLog::where('integration', $key)->where('status', 'FAILED')->latest('id')->first(),
                'successAt' => IntegrationLog::where('integration', $key)->where('status', 'SUCCESS')->max('finished_at')];
        }
        $connection = config('queue.default');

        return ['states' => $states, 'logs' => $query->latest('created_at')->latest('id')->paginate(30)->withQueryString(), 'filters' => $filters,
            'queueMode' => in_array($connection, ['database', 'redis', 'sync', 'null'], true) ? $connection : 'other'];
    }
}
