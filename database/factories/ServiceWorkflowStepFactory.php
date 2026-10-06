<?php

namespace Database\Factories;

use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceWorkflowStep> */
class ServiceWorkflowStepFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_type_id' => ServiceType::factory(),
            'step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Verifikasi Administrasi',
            'description' => null, 'is_required' => true,
        ];
    }
}
