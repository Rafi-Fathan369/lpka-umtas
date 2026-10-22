<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionReview;
use App\Models\SubmissionReviewDraft;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\ProposalV5;
use App\Services\Submissions\ReviewInput;
use App\Services\Submissions\SubmissionCoordination;
use App\Services\Submissions\SubmissionPdf;
use App\Services\Submissions\SubmissionWorkflowNotifier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SavePdfReviewAction
{
    /** @param array<string, mixed> $input */
    public function execute(User $actor, Submission $submission, SubmissionFile $file, array $input): SubmissionReview
    {
        $data = app(ReviewInput::class)->validate($input);
        $hash = hash('sha256', json_encode([$file->id, $data], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $submission, $file, $data, $hash): SubmissionReview {
            $actor = $actor->fresh();
            $submission = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor instanceof User && app(ProposalV5::class)->head($actor, $submission), 403);
            $existing = SubmissionReview::where('request_key', $data['request_key'])->first();
            if ($existing) {
                abort_unless((int) $existing->getAttribute('submission_id') === $submission->id && (int) $existing->getAttribute('reviewer_id') === $actor->id && hash_equals((string) $existing->getAttribute('request_hash'), $hash), 409);

                return $existing;
            }
            Gate::forUser($actor)->authorize('actOnCurrentStep', $submission);
            abort_unless($submission->currentWorkflowStep?->role_key === 'kepala_lpka' && (int) $data['expected_epoch'] === (int) $submission->getAttribute('review_epoch'), 409, 'Tahap berubah. Muat ulang dokumen sebelum mengirim review.');
            $file = $submission->files()->whereKey($file->id)->lockForUpdate()->firstOrFail();
            abort_unless($file->is_current, 409, 'Review hanya dapat dikirim untuk versi terkini.');
            $path = app(SubmissionPdf::class)->path($submission, $file);
            abort_unless(hash_equals($data['expected_sha256'], (string) hash_file('sha256', $path)), 409, 'Isi PDF berubah sejak dibuka. Muat ulang dan periksa kembali.');
            $draft = SubmissionReviewDraft::where('submission_file_id', $file->id)->where('reviewer_id', $actor->id)->where('review_epoch', $data['expected_epoch'])->lockForUpdate()->first();
            if ($draft) {
                abort_unless($draft->getAttribute('submitted_at') === null && (int) ($data['draft_revision'] ?? -1) === (int) $draft->getAttribute('revision'), 409, 'Draft berubah. Muat ulang sebelum mengirim keputusan.');
            }
            $review = $submission->reviews()->create([
                'submission_file_id' => $file->id, 'reviewer_id' => $actor->id, 'request_key' => $data['request_key'], 'request_hash' => $hash,
                'file_sha256' => hash_file('sha256', $path), 'operation' => $data['operation'], 'visibility' => $data['visibility'],
                'applicant_message' => $data['applicant_message'] ?? null, 'admin_instruction' => $data['admin_instruction'] ?? null,
                'meeting_at' => ! empty($data['meeting_at']) ? CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['meeting_at'], 'Asia/Jakarta')->utc() : null,
                'meeting_place' => $data['meeting_place'] ?? null, 'hardcopy_document' => $data['hardcopy_document'] ?? null, 'hardcopy_copies' => $data['hardcopy_copies'] ?? null,
            ]);
            foreach ($data['annotations'] as $annotation) {
                $review->annotations()->create(['page' => $annotation['page'], 'tool' => $annotation['tool'],
                    'geometry' => array_intersect_key($annotation, array_flip(['x', 'y', 'w', 'h', 'points'])), 'comment' => $annotation['comment'] ?? null]);
            }
            $operation = $data['operation'];
            if (in_array($operation, ['approved', 'revision_requested', 'rejected'], true)) {
                app(AdvanceSubmissionWorkflowAction::class)->execute($submission, $actor, $operation, $data['applicant_message'] ?? null, array_values(array_map('intval', $data['revision_requirements'] ?? [])));
                $approval = $submission->approvals()->reorder('id', 'desc')->firstOrFail();
                $task = app(SubmissionCoordination::class)->fromApproval($submission->fresh(), $approval);
                $task->update(['submission_review_id' => $review->id]);
            } else {
                $changes = ['review_epoch' => (int) $submission->getAttribute('review_epoch') + 1];
                if ($operation === 'return_admin') {
                    $adminStep = $submission->serviceType->workflowSteps()->where('role_key', 'super_admin')->firstOrFail();
                    $changes += ['review_resume_step_id' => $submission->current_workflow_step_id, 'current_workflow_step_id' => $adminStep->id, 'status' => 'IN_REVIEW'];
                }
                $submission->forceFill($changes)->save();
                $submission->adminFollowUps()->create(['submission_review_id' => $review->id, 'kind' => $operation]);
                app(SubmissionCoordination::class)->administrators($submission, 'head_instruction');
                if ($data['visibility'] === 'APPLICANT') {
                    app(SubmissionWorkflowNotifier::class)->applicant($submission, 'head_request', $submission->status, 'Ada catatan atau permintaan pemeriksa. Buka pengajuan untuk melihatnya.');
                }
            }
            $submission->histories()->create(['user_id' => $actor->id, 'action' => 'PDF_REVIEW_SUBMITTED', 'from_status' => $submission->status, 'to_status' => $submission->fresh()->status]);
            app(AuditRecorder::class)->record('PDF_REVIEW_SUBMITTED', $actor, $review, $submission->division_id);
            $draft?->update(['submitted_at' => now()]);

            return $review;
        });
    }
}
