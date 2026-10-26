<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionReview;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\DocumentReviewInput;
use App\Services\Submissions\ReadableReviewPdf;
use App\Services\Submissions\SubmissionPdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SaveDocumentReviewAction
{
    /** @param array<string, mixed> $input */
    public function execute(User $actor, Submission $submission, SubmissionFile $file, array $input): SubmissionReview
    {
        $data = app(DocumentReviewInput::class)->validate($input);

        return DB::transaction(function () use ($actor, $submission, $file, $data): SubmissionReview {
            $actor = $actor->fresh();
            abort_unless($actor && $actor->canAccessApplication() && $actor->hasVerifiedEmail() && ! $actor->hasRole('mahasiswa'), 403);
            $submission = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('view', $submission);
            $file = SubmissionFile::whereKey($file->id)->lockForUpdate()->firstOrFail();
            $path = app(SubmissionPdf::class)->path($submission, $file);
            $digest = hash_file('sha256', $path);
            abort_unless(hash_equals($data['expected_sha256'], (string) $digest), 409, 'Isi PDF berubah. Muat ulang dokumen.');
            $hash = hash('sha256', json_encode([$submission->id, $file->id, $data], JSON_THROW_ON_ERROR));
            $existing = SubmissionReview::where('request_key', $data['request_key'])->first();
            if ($existing) {
                abort_unless($existing->getAttribute('reviewer_id') === $actor->id && hash_equals($existing->getAttribute('request_hash'), $hash), 409);

                return $existing;
            }
            Gate::forUser($actor)->authorize('actOnCurrentStep', $submission);
            abort_unless(! $submission->isLetter() && $file->is_current && (int) $submission->getAttribute('review_epoch') === (int) $data['expected_epoch'], 409, 'Giliran atau versi dokumen berubah. Muat ulang.');
            $pages = app(ReadableReviewPdf::class)->read($path, fn ($pdf, int $pages): int => $pages);
            if ($pages > 300) {
                throw ValidationException::withMessages(['annotations' => 'Halaman koreksi tidak tersedia atau PDF melebihi 300 halaman.']);
            }
            foreach ($data['annotations'] as $annotation) {
                if ($annotation['page'] > $pages) {
                    throw ValidationException::withMessages(['annotations' => 'Halaman koreksi tidak tersedia.']);
                }
            }
            $message = $data['applicant_message'] ?? null;
            if ($data['operation'] === 'revision_requested' && blank($message)) {
                $message = 'Silakan perbaiki dokumen sesuai tanda koreksi pada PDF.';
            }
            $review = SubmissionReview::create(['submission_id' => $submission->id, 'submission_file_id' => $file->id, 'reviewer_id' => $actor->id,
                'request_key' => $data['request_key'], 'request_hash' => $hash, 'file_sha256' => $digest,
                'operation' => $data['operation'], 'visibility' => $data['visibility'], 'applicant_message' => $message, 'created_at' => now()]);
            foreach ($data['annotations'] as $a) {
                $review->annotations()->create(['page' => $a['page'], 'tool' => $a['tool'], 'geometry' => array_intersect_key($a, array_flip(['x', 'y', 'w', 'h', 'points'])), 'comment' => $a['comment'] ?? null, 'created_at' => now()]);
            }
            app(AdvanceSubmissionWorkflowAction::class)->execute($submission, $actor, $data['operation'], $message,
                $data['operation'] === 'revision_requested' ? [$file->service_requirement_id] : [],
                $data['operation'] === 'approved' && $submission->currentWorkflowStep?->role_key === 'super_admin');
            app(AuditRecorder::class)->record('PDF_REVIEW_SUBMITTED', $actor, $review, $submission->division_id);

            return $review;
        });
    }
}
