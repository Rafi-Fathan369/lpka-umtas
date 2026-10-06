<?php

namespace Database\Factories;

use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\TrackingCodeGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Submission> */
class SubmissionFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'service_type_id' => ServiceType::factory(),
            'division_id' => fn (array $attributes) => ServiceType::where('id', $attributes['service_type_id'])->firstOrFail()->division_id,
            'tracking_code' => app(TrackingCodeGenerator::class)->generate(), 'title' => fake()->sentence(), 'description' => null,
            'status' => 'DRAFT', 'is_confidential' => fn (array $attributes) => ServiceType::where('id', $attributes['service_type_id'])->firstOrFail()->is_confidential];
    }

    public function guest(): static
    {
        return $this->state(fn () => ['user_id' => null, 'guest_name' => fake()->name(), 'guest_nim' => fake()->numerify('########'),
            'guest_study_program' => 'Informatika', 'guest_faculty' => 'Teknik', 'guest_email' => fake()->safeEmail(), 'guest_phone' => '081234567890']);
    }
}
