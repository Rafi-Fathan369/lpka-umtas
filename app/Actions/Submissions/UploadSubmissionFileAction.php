<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Services\Submissions\RequirementUploadValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class UploadSubmissionFileAction
{
    public function __construct(private RequirementUploadValidator $validator) {}

    // Guest uploads are performed only within the creation transaction, never by a public replacement route.
    public function execute(Submission $submission, int $requirementId, UploadedFile $upload, ?User $actor): SubmissionFile
    {
        $path = null;
        try {
            return DB::transaction(function () use ($submission, $requirementId, $upload, $actor, &$path): SubmissionFile {
                $submission = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
                if ($actor) {
                    Gate::forUser($actor)->authorize('update', $submission);
                } elseif ($submission->user_id !== null || $submission->status !== 'DRAFT' || DB::transactionLevel() < 2) {
                    abort(403);
                }
                $service = $submission->serviceType;
                if (! $service->isAvailable()) {
                    throw ValidationException::withMessages(['service_type_id' => 'Layanan tidak tersedia.']);
                }
                $this->validator->validate($service, [$requirementId => $upload], false);
                $requirement = $service->requirements()->findOrFail($requirementId);
                $version = (int) $submission->files()->where('service_requirement_id', $requirementId)->max('version') + 1;
                $path = Storage::disk('submissions')->putFile('submissions/'.$submission->id.'/'.$requirement->document_code, $upload, ['visibility' => 'private']);
                if ($path === false) {
                    throw new \RuntimeException('Penyimpanan dokumen gagal.');
                }
                $submission->files()->where('service_requirement_id', $requirementId)->where('is_current', true)->update(['is_current' => false]);
                $file = $submission->files()->create([
                    'uploaded_by' => $actor?->id, 'service_requirement_id' => $requirementId, 'document_category' => $requirement->document_code,
                    'original_name' => basename(str_replace('\\', '/', $upload->getClientOriginalName())), 'stored_name' => basename($path), 'file_path' => $path,
                    'mime_type' => $this->validator->mime($upload), 'file_size' => $upload->getSize(), 'version' => $version, 'is_current' => true,
                ]);
                $submission->histories()->create(['user_id' => $actor?->id, 'action' => 'FILE_UPLOADED', 'from_status' => $submission->status, 'to_status' => $submission->status]);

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
