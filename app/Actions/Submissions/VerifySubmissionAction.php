<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\User;

class VerifySubmissionAction
{
    public function __construct(private AdvanceSubmissionWorkflowAction $advance) {}

    public function execute(Submission $submission, User $actor, ?string $notes = null, ?string $route = null): Submission
    {
        return $this->advance->execute($submission, $actor, 'approved', $notes, verification: true, route: $route);
    }
}
