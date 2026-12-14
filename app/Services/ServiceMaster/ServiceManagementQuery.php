<?php

namespace App\Services\ServiceMaster;

use App\Models\ServiceType;
use App\Services\PublicWebsite\ServiceIntakeAvailability;
use Illuminate\Database\Eloquent\Collection;

class ServiceManagementQuery
{
    public function __construct(private ServiceIntakeAvailability $availability) {}

    /** @return array{total: int, ready: int, configuration: int, inactive: int, readiness: array<int, bool>, configuration_ids: list<int>} */
    public function summary(): array
    {
        $result = ['total' => 0, 'ready' => 0, 'configuration' => 0, 'inactive' => 0, 'readiness' => [], 'configuration_ids' => []];
        ServiceType::with(['division', 'requirements', 'workflowSteps'])->chunkById(100, function (Collection $services) use (&$result): void {
            foreach ($services as $service) {
                $ready = $this->availability->ready($service);
                $result['total']++;
                $result['readiness'][$service->id] = $ready;
                if (! $service->is_active || $service->archived_at !== null) {
                    $result['inactive']++;
                } elseif ($ready) {
                    $result['ready']++;
                } else {
                    $result['configuration']++;
                    $result['configuration_ids'][] = $service->id;
                }
            }
        });

        return $result;
    }
}
