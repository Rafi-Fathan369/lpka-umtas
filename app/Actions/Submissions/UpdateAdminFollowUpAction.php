<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\SubmissionAdminFollowUp;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\ProposalV5;
use App\Services\Submissions\SubmissionWorkflowNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateAdminFollowUpAction
{
    public function execute(User $actor, SubmissionAdminFollowUp $task, string $status, ?string $notes, int $expectedRevision): void
    {
        DB::transaction(function () use ($actor, $task, $status, $notes, $expectedRevision): void {
            $actor = $actor->fresh();
            abort_unless($actor instanceof User && app(ProposalV5::class)->administrator($actor), 403);
            $submission = Submission::whereKey($task->getAttribute('submission_id'))->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('view', $submission);
            $task = $submission->adminFollowUps()->whereKey($task->id)->lockForUpdate()->firstOrFail();
            if (! array_key_exists($status, SubmissionAdminFollowUp::STATUSES)) {
                throw ValidationException::withMessages(['status' => 'Status tindak lanjut tidak valid.']);
            }
            if ($task->getAttribute('status') === $status && $task->getAttribute('notes') === $notes) {
                return;
            }
            abort_unless($task->getAttribute('status') !== 'DONE' && (int) $task->getAttribute('revision') === $expectedRevision, 409, 'Tindak lanjut berubah atau sudah selesai. Muat ulang halaman.');
            $task->update(['status' => $status, 'notes' => $notes, 'handled_by' => $actor->id, 'revision' => $expectedRevision + 1]);
            $submission->histories()->create(['user_id' => $actor->id, 'action' => 'ADMIN_FOLLOW_UP_UPDATED', 'from_status' => $submission->status, 'to_status' => $submission->status]);
            $submission->comments()->create(['user_id' => $actor->id, 'visibility' => 'INTERNAL', 'body' => SubmissionAdminFollowUp::STATUSES[$status].($notes ? "\n".$notes : '')]);
            app(AuditRecorder::class)->record('ADMIN_FOLLOW_UP_UPDATED', $actor, $task, $submission->division_id);
            if ($status === 'DONE' && $task->getAttribute('kind') === 'return_admin' && $submission->getAttribute('review_resume_step_id')) {
                $resume = $submission->serviceType->workflowSteps()->whereKey($submission->getAttribute('review_resume_step_id'))->where('role_key', 'kepala_lpka')->firstOrFail();
                $submission->forceFill(['current_workflow_step_id' => $resume->id, 'review_resume_step_id' => null, 'review_epoch' => (int) $submission->getAttribute('review_epoch') + 1])->save();
                $submission->unsetRelation('currentWorkflowStep');
            }
            if ($status === 'DONE' && in_array($task->getAttribute('kind'), ['meeting', 'hardcopy', 'return_admin'], true) && $submission->currentWorkflowStep) {
                app(SubmissionWorkflowNotifier::class)->reviewers($submission, $submission->currentWorkflowStep, $actor);
            }
        });
    }
}
