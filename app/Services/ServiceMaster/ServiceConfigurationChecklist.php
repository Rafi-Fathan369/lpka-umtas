<?php

namespace App\Services\ServiceMaster;

use App\Enums\ServiceFormProfile;
use App\Models\ServiceType;
use App\Services\PublicWebsite\ServiceIntakeAvailability;
use App\Services\Submissions\SubmissionProfileRules;
use Illuminate\Validation\ValidationException;

class ServiceConfigurationChecklist
{
    /** @return array<int, bool> */
    public function execute(ServiceType $service): array
    {
        if (! $service->exists) {
            return array_fill(1, 5, false);
        }
        $service->loadMissing(['division', 'requirements', 'workflowSteps']);
        $external = ! $service->acceptsInternalSubmissions();
        $documents = true;
        if (! $external) {
            try {
                app(SubmissionProfileRules::class)->assertLpjRequirements($service);
                if ($service->form_profile === ServiceFormProfile::ORMAWA_SK) {
                    $documents = $service->requirements->where('is_required', true)->isNotEmpty();
                }
            } catch (ValidationException) {
                $documents = false;
            }
        }

        return [
            1 => filled($service->name) && filled($service->code) && filled($service->slug),
            2 => $service->division_id === null ? ! $service->workflowSteps->contains('role_key', 'kepala_bagian') : (bool) $service->division?->is_active,
            3 => $documents,
            4 => $external || $service->form_profile === ServiceFormProfile::CORRESPONDENCE || $service->workflowSteps->isNotEmpty(),
            5 => app(ServiceIntakeAvailability::class)->ready($service),
        ];
    }
}
