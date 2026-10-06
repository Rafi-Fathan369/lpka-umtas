<?php

namespace Database\Factories;

use App\Models\Division;
use App\Models\ServiceType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ServiceType> */
class ServiceTypeFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->sentence(3);

        return [
            'division_id' => Division::factory(),
            'code' => Str::upper(fake()->unique()->bothify('SVC-??????')),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => null,
            'allow_guest' => false,
            'is_confidential' => false,
            'is_active' => true,
        ];
    }
}
