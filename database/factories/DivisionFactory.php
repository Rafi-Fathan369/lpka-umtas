<?php

namespace Database\Factories;

use App\Models\Division;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Division> */
class DivisionFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'code' => fake()->unique()->lexify('DIV-??????'),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => null,
            'is_active' => true,
        ];
    }
}
