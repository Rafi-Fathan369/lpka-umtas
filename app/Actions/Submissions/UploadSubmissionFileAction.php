<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Services\Submissions\RequirementUploadValidator;
use App\Services\Submissions\SubmissionCoordination;
use App\Services\Submissions\SubmissionWorkflowNotifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class UploadSubmissionFileAction
{
    public function __construct(private RequirementUploadValidator $validator, private SubmissionWorkflowNotifier $notifier) {}

    // Guest uploads are performed only within the creation transaction, never by a public replacement route.
    public function execute(Submission $submission, int $requirementId, UploadedFile $upload, ?User $actor): SubmissionFile
    {
        $path = null;
        try {
            return DB::transaction(function () use ($submission, $requirementId, $upload, $actor, &$path): SubmissionFile {
                $submission = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
                $revision = false;
                $revisionRequirement = null;
                $revisionApproval = null;
                if ($actor) {
                    $revision = $submission->status === 'REVISION_REQUIRED';
                    Gate::forUser($actor)->authorize($revision ? 'uploadRevision' : 'update', $submission);
                } elseif ($submission->user_id !== null || $submission->status !== 'DRAFT' || DB::transactionLevel() < 2) {
                    abort(403);
                }
                $service = $submission->serviceType;
                if (! $revision && ! $service->isAvailable()) {
                    throw ValidationException::withMessages(['service_type_id' => 'Layanan tidak tersedia.']);
                }
                $this->validator->validate($service, [$requirementId => $upload], false);
                $requirement = $service->requirements()->findOrFail($requirementId);
                if ($revision) {
                    $revisionApproval = $submission->approvals()->where('decision', 'revision_requested')->latest('id')->lockForUpdate()->first();
                    $revisionRequirement = $revisionApproval?->revisionRequirements()->where('service_requirement_id', $requirementId)->lockForUpdate()->first();
                    if (! $revisionApproval || ! $revisionRequirement) {
                        throw ValidationException::withMessages(['service_requirement_id' => 'Dokumen ini tidak termasuk persyaratan revisi.']);
                    }
                }
                $version = (int) $submission->files()->where('service_requirement_id', $requirementId)->max('version') + 1;
                $path = Storage::disk('submissions')->putFile('submissions/'.$submission->id.'/'.$requirement->document_code, $upload, ['visibility' => 'private']);
                if ($path === false) {
                    throw new \RuntimeException('Penyimpanan dokumen gagal.');
                }
                $submission->files()->where('service_requirement_id', $requirementId)->where('is_current', true)->update(['is_current' => false]);
                $file = $submission->files()->create([
                    'uploaded_by' => $actor?->id, 'service_requirement_id' => $requirementId, 'document_category' => $requirement->document_code,
                    'original_name' => $submission->isLetter() ? preg_replace('/[\x00-\x1F\x7F]/', '', basename(str_replace('\\', '/', $upload->getClientOriginalName()))) : basename(str_replace('\\', '/', $upload->getClientOriginalName())), 'stored_name' => basename($path), 'file_path' => $path,
                    'mime_type' => $this->validator->mime($upload), 'file_size' => $upload->getSize(), 'version' => $version, 'is_current' => true,
                ]);
                if ($revision) {
                    $revisionRequirement->update(['submission_file_id' => $file->id]);
                }
                $submission->histories()->create([
                    'user_id' => $actor?->id, 'action' => $revision ? 'REVISION_UPLOADED' : 'FILE_UPLOADED',
                    'from_status' => $submission->status, 'to_status' => $submission->status,
                ]);
                if ($revision) {
                    $remaining = $revisionApproval->revisionRequirements()->whereNull('submission_file_id')->exists();
                    if (! $remaining) {
                        $submission->update(['status' => 'REVISED']);
                        $submission->histories()->create([
                            'user_id' => $actor?->id, 'action' => 'REVISED',
                            'from_status' => 'REVISION_REQUIRED', 'to_status' => 'REVISED',
                        ]);
                        $step = $submission->currentWorkflowStep;
                        if ($step) {
                            $this->notifier->reviewers($submission, $step);
                        }
                        if ($submission->getAttribute('proposal_v5') && $step?->role_key !== 'super_admin') {
                            app(SubmissionCoordination::class)->administrators($submission, 'proposal_revised');
                        }
                    }
                }

                return $file;
            });
        } catch (Throwable $e) {
            if (is_string($path)) {
                Storage::disk('submissions')->delete($path);
            }
            throw $e;
        }
    }
}
