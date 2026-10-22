<?php

namespace App\Actions\Submissions;

use App\Enums\ServiceFormProfile;
use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\SubmissionWorkflowNotifier;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CompleteSubmissionAction
{
    public function __construct(private SubmissionWorkflowNotifier $notifier) {}

    public function execute(Submission $submission, User $actor, string $fromStatus): Submission
    {
        if ($submission->isLetter()) {
            Gate::forUser($actor)->authorize('complete', $submission->letterDetail);
        } else {
            // Completion is the final operation of an authorized decision transaction.
            // A direct action call must never bypass the configured final reviewer.
            if (DB::transactionLevel() < 1) {
                throw new AuthorizationException;
            }
            $submission = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('view', $submission);
            $lastStep = $submission->serviceType->workflowSteps()->reorder('step_order', 'desc')->first();
            $decision = $submission->approvals()->reorder('id', 'desc')->first();
            $permitted = $lastStep && match ($lastStep->role_key) {
                'super_admin' => $actor->hasRole('super_admin') && $actor->can('verify-submission'),
                'kepala_bagian' => $actor->hasRole('kepala_bagian') && $actor->division_id === $submission->division_id && $actor->can('review-division-submission'),
                'kepala_lpka' => $actor->hasRole('kepala_lpka') && $actor->can('approve-head-submission'),
                default => false,
            };
            if (! $permitted || $submission->status !== 'APPROVED' || $fromStatus !== 'APPROVED' || $submission->current_workflow_step_id !== null
                || ! $decision || $decision->decision !== 'approved' || $decision->approver_id !== $actor->id || $decision->workflow_step_id !== $lastStep->id) {
                throw new AuthorizationException;
            }
        }
        if ($submission->proposalFollowUp()->exists() || $submission->getAttribute('proposal_v5')) {
            app(SyncAdministrativeDocumentsAction::class)->execute($submission, $actor);
            $this->notifier->applicant($submission, 'proposal_approved', 'APPROVED', 'Proposal disetujui. Setelah kegiatan berlangsung, konfirmasikan tanggal selesai aktual melalui halaman proposal.');

            return $submission;
        }
        $submission->update(['status' => 'COMPLETED', 'current_workflow_step_id' => null, 'completed_at' => now()]);
        $submission->histories()->create([
            'user_id' => $actor->id, 'action' => 'COMPLETED', 'from_status' => $fromStatus, 'to_status' => 'COMPLETED',
        ]);
        if ($submission->form_profile !== ServiceFormProfile::STANDARD) {
            app(SyncAdministrativeDocumentsAction::class)->execute($submission, $actor);
        }
        $this->notifier->applicant($submission, 'completed', 'COMPLETED', 'Pengajuan Anda telah selesai.');
        $link = $submission->parentProposalLink;
        if ($link) {
            $link->proposal->histories()->create(['user_id' => $actor->id, 'action' => 'LINKED_LPJ_ACCEPTED', 'from_status' => 'APPROVED', 'to_status' => 'APPROVED', 'notes' => 'LPJ '.$submission->tracking_code.' diterima melalui persetujuan akhir workflow LPJ. Arsip terhubung dengan proposal ini.']);
        }

        return $submission;
    }
}
