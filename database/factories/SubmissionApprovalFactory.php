<?php

namespace Database\Factories;

use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\SubmissionApproval;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SubmissionApproval> */
class SubmissionApprovalFactory extends Factory
{
    public function definition(): array
    {
        return ['submission_id' => Submission::factory(), 'workflow_step_id' => ServiceWorkflowStep::factory(),
            'approver_id' => User::factory(), 'decision' => 'approved', 'notes' => null, 'decided_at' => now()];
    }
}
