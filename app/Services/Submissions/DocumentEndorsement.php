<?php

namespace App\Services\Submissions;

use App\Models\Submission;
use App\Models\SubmissionApproval;
use App\Models\SubmissionDocumentEndorsement;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DocumentEndorsement
{
    public function approval(User $actor, Submission $submission, SubmissionFile $file): ?SubmissionApproval
    {
        if (! $actor->canAccessApplication() || ! $actor->hasVerifiedEmail() || ! $actor->hasRole('kepala_lpka')
            || $actor->hasAnyRole(['mahasiswa', 'kepala_bagian']) || ! $actor->can('approve-head-submission')
            || ! Gate::forUser($actor)->allows('view', $submission) || $submission->isLetter()
            || ! in_array($submission->status, ['IN_REVIEW', 'APPROVED', 'COMPLETED'], true)
            || $file->submission_id !== $submission->id || ! $file->is_current || $file->mime_type !== 'application/pdf') {
            return null;
        }
        $last = $submission->serviceType->workflowSteps()->reorder('step_order', 'desc')->first();
        $approval = $submission->approvals()->with('workflowStep')->reorder('id', 'desc')->first();
        if (! $approval || $approval->decision !== 'approved' || $approval->approver_id !== $actor->id) {
            return null;
        }

        return in_array($submission->status, ['APPROVED', 'COMPLETED'], true) && $submission->current_workflow_step_id === null && $last?->role_key === 'kepala_lpka' && $approval->workflow_step_id === $last->id ? $approval : null;
    }

    public function base(Submission $submission, SubmissionFile $file, ?SubmissionApproval $approval = null): ?SubmissionDocumentEndorsement
    {
        $cutoff = $submission->approvals()->whereIn('decision', ['revision_requested', 'rejected'])->max('id') ?? 0;

        return $submission->endorsements()->where('submission_file_id', $file->id)
            ->where('submission_approval_id', '>', $cutoff)->when($approval, fn ($query) => $query->where('submission_approval_id', '<', $approval->id))
            ->orderByDesc('submission_approval_id')->first();
    }

    public function path(SubmissionDocumentEndorsement $endorsement): string
    {
        $path = (string) $endorsement->getAttribute('file_path');
        abort_unless(preg_match('~^endorsements/'.$endorsement->getAttribute('submission_id').'/[a-f0-9]{40}\.pdf$~D', $path) === 1, 404);
        $disk = Storage::disk('submissions');
        abort_unless($disk->exists($path) && hash_equals((string) $endorsement->getAttribute('file_sha256'), (string) hash_file('sha256', $disk->path($path))), 409, 'Integritas salinan PDF tidak sesuai.');

        return $disk->path($path);
    }
}
