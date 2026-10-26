<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\SubmissionLetterTypes;
use App\Services\Submissions\SubmissionProfileRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class SaveDraftSubmissionMetadataAction
{
    /** @param array<string, mixed> $data */
    public function execute(Submission $submission, User $actor, array $data): void
    {
        DB::transaction(function () use ($submission, $actor, $data): void {
            $submission = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('update', $submission);
            $core = Validator::make($data, ['title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:10000']])->validate();
            $metadata = app(SubmissionProfileRules::class)->metadata($submission->form_profile, $data, $actor, false);
            $metadata += app(SubmissionLetterTypes::class)->metadata($submission->requires_letter_type, $data + ['letter_type' => $submission->letter_type?->value], false);
            $submission->update($core + $metadata);
            $submission->histories()->create(['user_id' => $actor->id, 'action' => 'DRAFT_METADATA_UPDATED', 'from_status' => 'DRAFT', 'to_status' => 'DRAFT']);
        });
    }
}
