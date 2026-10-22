<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionReviewDraft;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\ProposalV5;
use App\Services\Submissions\ReviewInput;
use App\Services\Submissions\SubmissionPdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SavePdfReviewDraftAction
{
    /** @param array<string, mixed> $input */
    public function execute(User $actor, Submission $submission, SubmissionFile $file, array $input): SubmissionReviewDraft
    {
        $data = app(ReviewInput::class)->validate($input, true);

        return DB::transaction(function () use ($actor, $submission, $file, $data): SubmissionReviewDraft {
            $actor = $actor->fresh();
            $submission = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor instanceof User && app(ProposalV5::class)->head($actor, $submission), 403);
            Gate::forUser($actor)->authorize('actOnCurrentStep', $submission);
            abort_unless($submission->currentWorkflowStep?->role_key === 'kepala_lpka' && (int) $data['expected_epoch'] === (int) $submission->getAttribute('review_epoch'), 409, 'Tahap berubah. Muat ulang sebelum menyimpan draft.');
            $file = $submission->files()->whereKey($file->id)->lockForUpdate()->firstOrFail();
            abort_unless($file->is_current, 409);
            $digest = (string) hash_file('sha256', app(SubmissionPdf::class)->path($submission, $file));
            abort_unless(hash_equals($data['expected_sha256'], $digest), 409, 'Isi PDF berubah.');
            $draft = SubmissionReviewDraft::where('submission_file_id', $file->id)->where('reviewer_id', $actor->id)->where('review_epoch', $data['expected_epoch'])->lockForUpdate()->first();
            $payload = array_diff_key($data, array_flip(['request_key', 'expected_epoch', 'expected_sha256', 'draft_revision']));
            if ($draft) {
                abort_if($draft->getAttribute('submitted_at') !== null, 409);
                // MySQL canonicalizes JSON object key order; equivalent validated payloads are retries.
                if ($draft->getAttribute('payload') == $payload) {
                    return $draft;
                }
                abort_unless((int) $draft->getAttribute('revision') === (int) $data['draft_revision'], 409, 'Draft lebih baru tersedia. Muat ulang sebelum menimpa.');
                $draft->update(['payload' => $payload, 'revision' => (int) $draft->getAttribute('revision') + 1]);
            } else {
                abort_unless((int) $data['draft_revision'] === 0, 409);
                $draft = SubmissionReviewDraft::create(['submission_id' => $submission->id, 'submission_file_id' => $file->id, 'reviewer_id' => $actor->id, 'review_epoch' => $data['expected_epoch'], 'file_sha256' => $digest, 'payload' => $payload, 'revision' => 1]);
            }
            app(AuditRecorder::class)->record('PDF_REVIEW_DRAFT_SAVED', $actor, $draft, $submission->division_id);

            return $draft;
        });
    }
}
