<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\User;

class RequestSubmissionRevisionAction
{
    public function __construct(private AdvanceSubmissionWorkflowAction $advance) {}

    /** @param list<int> $requirementIds */
    public function execute(Submission $submission, User $actor, string $reason, array $requirementIds): Submission
    {
        return $this->advance->execute($submission, $actor, 'revision_requested', $reason, $requirementIds);
    }
}
