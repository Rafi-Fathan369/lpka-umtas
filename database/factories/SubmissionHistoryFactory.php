<?php

namespace Database\Factories;

use App\Models\Submission;
use App\Models\SubmissionHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SubmissionHistory> */
class SubmissionHistoryFactory extends Factory
{
    public function definition(): array
    {
        return ['submission_id' => Submission::factory(), 'user_id' => null, 'action' => 'CREATED', 'from_status' => null, 'to_status' => 'DRAFT', 'notes' => null];
    }
}
