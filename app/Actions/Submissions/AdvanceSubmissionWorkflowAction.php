<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\SubmissionCoordination;
use App\Services\Submissions\SubmissionWorkflowNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AdvanceSubmissionWorkflowAction
{
    public function __construct(private SubmissionWorkflowNotifier $notifier, private CompleteSubmissionAction $complete) {}

    /** @param list<int> $requirementIds */
    public function execute(Submission $submission, User $actor, string $decision, ?string $notes = null, array $requirementIds = [], bool $verification = false, ?string $route = null): Submission
    {
        return DB::transaction(function () use ($submission, $actor, $decision, $notes, $requirementIds, $verification, $route): Submission {
            $actor = $actor->fresh();
            abort_unless($actor instanceof User && $actor->hasVerifiedEmail(), 403);
            $submission = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            $step = $submission->currentWorkflowStep;
            abort_if(! $step || $step->service_type_id !== $submission->service_type_id, 409, 'Tahap workflow pengajuan sudah berubah.');

            $ability = match ($decision) {
                'approved' => $verification ? 'verify' : 'approveCurrentStep',
                'revision_requested' => 'requestRevision',
                'rejected' => 'reject',
                default => null,
            };
            abort_if($ability === null, 422, 'Keputusan tidak didukung.');
            Gate::forUser($actor)->authorize($ability, $submission);
            if ($submission->getAttribute('proposal_v5')) {
                $submission->forceFill(['review_epoch' => (int) $submission->getAttribute('review_epoch') + 1])->save();
                if ($decision === 'approved' && $step->role_key === 'super_admin' && $submission->getAttribute('proposal_route') === null) {
                    $allowed = ['head' => $submission->getAttribute('proposal_direct_allowed'), 'division' => $submission->getAttribute('proposal_division_allowed')];
                    if (! $route || ! ($allowed[$route] ?? false)) {
                        throw ValidationException::withMessages(['proposal_route' => 'Pilih jalur penerusan Proposal yang diizinkan.']);
                    }
                    $submission->forceFill(['proposal_route' => $route])->save();
                    $submission->histories()->create(['user_id' => $actor->id, 'action' => 'PROPOSAL_ROUTED', 'from_status' => $submission->status, 'to_status' => $submission->status, 'notes' => $route === 'head' ? 'Diteruskan langsung ke Kepala LPKA.' : 'Diteruskan melalui Kepala Bagian lalu Kepala LPKA.']);
                    app(AuditRecorder::class)->record('PROPOSAL_ROUTED', $actor, $submission, $submission->division_id);
                }
            }
            if ($verification && ($decision !== 'approved' || $step->role_key !== 'super_admin')) {
                abort(403);
            }

            $approval = $submission->approvals()->create([
                'workflow_step_id' => $step->id, 'approver_id' => $actor->id,
                'decision' => $decision, 'notes' => $notes, 'decided_at' => now(),
            ]);
            $from = $submission->status;

            if ($decision === 'revision_requested') {
                if ($requirementIds === []) {
                    throw ValidationException::withMessages(['requirement_ids' => 'Pilih minimal satu dokumen untuk diperbaiki.']);
                }
                $requirements = $submission->serviceType->requirements()->whereIn('id', $requirementIds)->get();
                if ($requirements->count() !== count(array_unique($requirementIds))) {
                    throw ValidationException::withMessages(['requirement_ids' => 'Persyaratan revisi harus berasal dari layanan pengajuan ini.']);
                }
                foreach ($requirements as $requirement) {
                    $approval->revisionRequirements()->create(['service_requirement_id' => $requirement->id]);
                }
                $submission->comments()->create([
                    'user_id' => $actor->id, 'visibility' => 'APPLICANT', 'body' => $notes,
                ]);
                $submission->update(['status' => 'REVISION_REQUIRED']);
                $submission->histories()->create([
                    'user_id' => $actor->id, 'action' => 'REVISION_REQUESTED',
                    'from_status' => $from, 'to_status' => 'REVISION_REQUIRED',
                ]);
                $this->notifier->applicant($submission, 'revision_requested', 'REVISION_REQUIRED', 'Pengajuan Anda memerlukan revisi. Buka pengajuan untuk melihat catatan dan dokumen yang perlu diperbaiki.');
            } elseif ($decision === 'rejected') {
                $submission->comments()->create([
                    'user_id' => $actor->id, 'visibility' => 'APPLICANT', 'body' => $notes,
                ]);
                $submission->update(['status' => 'REJECTED', 'current_workflow_step_id' => null]);
                $submission->histories()->create([
                    'user_id' => $actor->id, 'action' => 'REJECTED', 'from_status' => $from, 'to_status' => 'REJECTED',
                ]);
                $this->notifier->applicant($submission, 'rejected', 'REJECTED', 'Pengajuan Anda ditolak. Silakan masuk untuk melihat catatan yang disampaikan.');
            } else {
                foreach ($submission->serviceType->requirements as $requirement) {
                    if ($requirement->is_required && ! $submission->files()->where('service_requirement_id', $requirement->id)->where('is_current', true)->exists()) {
                        throw ValidationException::withMessages(['workflow' => 'Pengajuan harus memiliki semua dokumen wajib sebelum diproses.']);
                    }
                }
                $next = $submission->serviceType->workflowSteps()->where('step_order', '>', $step->step_order)->orderBy('step_order')->first();
                if ($submission->getAttribute('proposal_v5') && $step->role_key === 'super_admin' && $submission->getAttribute('proposal_route') === 'head') {
                    $next = $submission->serviceType->workflowSteps()->where('role_key', 'kepala_lpka')->firstOrFail();
                }
                $isAdminVerification = $step->role_key === 'super_admin' && $step->step_order === 1;
                $action = $isAdminVerification ? 'ADMIN_VERIFIED' : 'APPROVED';
                $status = $next ? 'IN_REVIEW' : 'APPROVED';
                if ($next) {
                    $submission->update(['status' => $status, 'current_workflow_step_id' => $next->id, 'completed_at' => null]);
                } else {
                    $submission->update(['status' => $status, 'current_workflow_step_id' => null, 'completed_at' => null]);
                }
                $submission->histories()->create([
                    'user_id' => $actor->id, 'action' => $action, 'from_status' => $from, 'to_status' => $status,
                ]);
                if (! $next) {
                    $this->complete->execute($submission, $actor, $status);
                } else {
                    $this->notifier->applicant($submission, 'workflow_updated', $status, 'Tahap pengajuan Anda telah diperbarui.');
                    $this->notifier->reviewers($submission, $next, $actor);
                }
            }

            if ($submission->getAttribute('proposal_v5') && $step->role_key === 'kepala_lpka') {
                app(SubmissionCoordination::class)->fromApproval($submission, $approval);
            }

            return $submission->fresh(['currentWorkflowStep']);
        });
    }
}
