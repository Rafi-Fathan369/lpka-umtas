<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\User;

class RejectSubmissionAction
{
    public function __construct(private AdvanceSubmissionWorkflowAction $advance) {}

    public function execute(Submission $submission, User $actor, string $reason): Submission
    {
        return $this->advance->execute($submission, $actor, 'rejected', $reason);
    }
}
