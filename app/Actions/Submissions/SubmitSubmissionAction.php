<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\RequirementUploadValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SubmitSubmissionAction
{
    public function __construct(private RequirementUploadValidator $validator) {}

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
            $this->validator->validate($submission->serviceType, [], true, $submission);
            $submission->update(['status' => 'SUBMITTED', 'submitted_at' => now()]);
            $submission->histories()->create(['user_id' => $actor?->id, 'action' => 'SUBMITTED', 'from_status' => 'DRAFT', 'to_status' => 'SUBMITTED']);

            return $submission;
        });
    }
}
