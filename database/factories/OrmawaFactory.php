<?php

namespace Database\Factories;

use App\Enums\OrmawaCategory;
use App\Models\Ormawa;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ormawa> */
class OrmawaFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->company(), 'category' => OrmawaCategory::UKM, 'is_active' => false, 'sort_order' => 0];
    }
}
