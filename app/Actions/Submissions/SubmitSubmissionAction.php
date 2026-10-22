<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\RequirementUploadValidator;
use App\Services\Submissions\SubmissionProfileRules;
use App\Services\Submissions\SubmissionWorkflowNotifier;
use App\Services\Users\AccountProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SubmitSubmissionAction
{
    public function __construct(private RequirementUploadValidator $validator, private SubmissionWorkflowNotifier $notifier) {}

    public function execute(Submission $submission, ?User $actor): Submission
    {
        return DB::transaction(function () use ($submission, $actor): Submission {
            $submission = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            if ($actor) {
                Gate::forUser($actor)->authorize('update', $submission);
            } elseif ($submission->user_id !== null || $submission->status !== 'DRAFT' || DB::transactionLevel() < 2) {
                abort(403);
            }
            if (! $submission->serviceType->isAvailable() || (! $actor && ! $submission->serviceType->allow_guest)) {
                throw ValidationException::withMessages(['service_type_id' => 'Layanan tidak tersedia.']);
            }
            app(SubmissionProfileRules::class)->validateSending($submission);
            if ($actor) {
                app(AccountProfile::class)->assertReady($actor->fresh(), $submission->serviceType);
            }
            $firstStep = $submission->serviceType->workflowSteps()->orderBy('step_order')->lockForUpdate()->first();
            if (! $firstStep) {
                throw ValidationException::withMessages(['service_type_id' => 'Layanan belum memiliki alur pemeriksaan. Hubungi pengelola layanan.']);
            }
            $this->validator->validate($submission->serviceType, [], true, $submission);
            $submission->update(['status' => 'SUBMITTED', 'submitted_at' => now(), 'current_workflow_step_id' => $firstStep->id]);
            $submission->histories()->create(['user_id' => $actor?->id, 'action' => 'SUBMITTED', 'from_status' => 'DRAFT', 'to_status' => 'SUBMITTED']);
            $this->notifier->reviewers($submission, $firstStep);
            if ($actor) {
                $this->notifier->applicant($submission, 'submitted', 'SUBMITTED', 'Pengajuan Anda telah dikirim.');
            }

            return $submission;
        });
    }
}
