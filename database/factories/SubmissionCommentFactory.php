<?php

namespace Database\Factories;

use App\Models\Submission;
use App\Models\SubmissionComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SubmissionComment> */
class SubmissionCommentFactory extends Factory
{
    public function definition(): array
    {
        return ['submission_id' => Submission::factory(), 'user_id' => User::factory(), 'visibility' => 'APPLICANT', 'body' => fake()->sentence()];
    }
}
