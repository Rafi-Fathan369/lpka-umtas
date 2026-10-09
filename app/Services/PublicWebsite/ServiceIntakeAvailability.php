<?php

namespace App\Services\PublicWebsite;

use App\Enums\ServiceFormProfile;
use App\Models\ServiceType;
use App\Services\Submissions\SubmissionProfileRules;
use Illuminate\Validation\ValidationException;

class ServiceIntakeAvailability
{
    public function ready(ServiceType $service): bool
    {
        if (! $service->is_active || ! $service->division->is_active) {
            return false;
        }
        if (! $service->acceptsInternalSubmissions()) {
            return $service->externalSubmissionUrl() !== null;
        }
        $service->loadMissing(['requirements', 'workflowSteps']);
        try {
            app(SubmissionProfileRules::class)->assertLpjRequirements($service);
        } catch (ValidationException) {
            return false;
        }
        if ($service->form_profile === ServiceFormProfile::CORRESPONDENCE) {
            return $service->allow_guest && ! $service->is_confidential && $service->workflowSteps->isEmpty()
                && ServiceType::available()->where('form_profile', 'CORRESPONDENCE')->count() === 1;
        }

        return $service->workflowSteps->isNotEmpty();
    }
}
