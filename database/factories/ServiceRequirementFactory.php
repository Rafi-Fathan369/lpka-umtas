<?php

namespace Database\Factories;

use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceRequirement> */
class ServiceRequirementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_type_id' => ServiceType::factory(),
            'name' => 'Proposal', 'document_code' => 'PROP', 'description' => null,
            'is_required' => true, 'allowed_extensions' => ['pdf', 'docx'], 'max_size_mb' => 10, 'sort_order' => 1,
        ];
    }
}
