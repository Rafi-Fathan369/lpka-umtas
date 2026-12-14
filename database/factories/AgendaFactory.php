<?php

namespace Database\Factories;

use App\Enums\AgendaCategory;
use App\Enums\AgendaVisibility;
use App\Models\Agenda;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Agenda> */
class AgendaFactory extends Factory
{
    public function definition(): array
    {
        return ['title' => fake()->sentence(3), 'category' => AgendaCategory::KEGIATAN, 'description' => null,
            'start_at' => now()->addDay()->startOfHour(), 'end_at' => null, 'location' => null,
            'visibility' => AgendaVisibility::INTERNAL, 'is_active' => false, 'attachment_is_public' => false];
    }
}
