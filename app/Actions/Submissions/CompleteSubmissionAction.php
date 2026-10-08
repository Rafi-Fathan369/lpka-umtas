<?php

namespace App\Actions\Submissions;

use App\Enums\ServiceFormProfile;
use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\SubmissionWorkflowNotifier;
use Illuminate\Support\Facades\Gate;

class CompleteSubmissionAction
{
    public function __construct(private SubmissionWorkflowNotifier $notifier) {}

    public function execute(Submission $submission, User $actor, string $fromStatus): Submission
    {
        if ($submission->isLetter()) {
            Gate::forUser($actor)->authorize('complete', $submission->letterDetail);
        }
        $submission->update(['status' => 'COMPLETED', 'current_workflow_step_id' => null, 'completed_at' => now()]);
        $submission->histories()->create([
            'user_id' => $actor->id, 'action' => 'COMPLETED', 'from_status' => $fromStatus, 'to_status' => 'COMPLETED',
        ]);
        if ($submission->form_profile !== ServiceFormProfile::STANDARD) {
            app(SyncAdministrativeDocumentsAction::class)->execute($submission, $actor);
        }
        $this->notifier->applicant($submission, 'completed', 'COMPLETED', 'Pengajuan Anda telah selesai.');

        return $submission;
    }
}
