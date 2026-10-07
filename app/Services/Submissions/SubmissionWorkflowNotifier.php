<?php

namespace App\Services\Submissions;

use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\SubmissionWorkflowNotification;
use App\Services\Integrations\SubmissionEmailDispatcher;

class SubmissionWorkflowNotifier
{
    public function applicant(Submission $submission, string $event, string $status, string $message): void
    {
        $applicant = $submission->user;
        if ($applicant) {
            $applicant->notify(new SubmissionWorkflowNotification($event, $submission->id, $status, $message));
            app(SubmissionEmailDispatcher::class)->schedule($submission, $event);
        }
    }

    public function reviewers(Submission $submission, ServiceWorkflowStep $step, ?User $exclude = null): void
    {
        $reviewers = User::role($step->role_key)->where('is_active', true);
        if ($step->role_key === 'kepala_bagian') {
            $reviewers->where('division_id', $submission->division_id);
        }
        foreach ($reviewers->get() as $reviewer) {
            if ($reviewer->id !== $exclude?->id && $reviewer->canAccessApplication()) {
                $reviewer->notify(new SubmissionWorkflowNotification(
                    'review_required', $submission->id, $submission->status,
                    $submission->confidential() ? 'Ada pengajuan yang menunggu pemeriksaan.' : 'Ada pengajuan yang menunggu pemeriksaan tahap '.$step->name.'.',
                ));
            }
        }
    }
}
