<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\SubmissionOutputFile;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Reporting\ReportFileValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

class UploadSubmissionOutputAction
{
    /** @param array<string, mixed> $data */
    public function execute(Submission $submission, User $actor, UploadedFile $upload, array $data): SubmissionOutputFile
    {
        $path = null;
        try {
            return DB::transaction(function () use ($submission, $actor, $upload, $data, &$path): SubmissionOutputFile {
                $submission = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
                Gate::forUser($actor)->authorize('create', [SubmissionOutputFile::class, $submission]);
                $attributes = Validator::make(array_intersect_key($data, array_flip(['document_number', 'document_date', 'is_released'])), [
                    'document_number' => ['required', 'string', 'max:255'], 'document_date' => ['required', 'date_format:Y-m-d'], 'is_released' => ['required', 'boolean'],
                ], ['required' => ':attribute wajib diisi.', 'date_format' => 'Tanggal dokumen tidak valid.'])->validate();
                Validator::make(['file' => $upload], ['file' => ['required', 'file', 'extensions:pdf']])->validate();
                $validator = app(ReportFileValidator::class);
                $validator->validate($upload);
                $version = (int) $submission->outputFiles()->max('version') + 1;
                $path = Storage::disk('submissions')->putFileAs('outputs/'.$submission->id, $upload, bin2hex(random_bytes(20)).'.pdf', ['visibility' => 'private']);
                if ($path === false) {
                    throw new \RuntimeException('Penyimpanan dokumen terbit gagal.');
                }
                $submission->outputFiles()->where('is_current', true)->update(['is_current' => false]);
                $original = preg_replace('/[\x00-\x1f\x7f]/u', '', basename(str_replace('\\', '/', $upload->getClientOriginalName()))) ?: 'dokumen.pdf';
                $file = $submission->outputFiles()->create($attributes + ['uploaded_by' => $actor->id, 'output_code' => 'SK_KEPENGURUSAN', 'original_name' => $original,
                    'stored_name' => basename($path), 'file_path' => $path, 'mime_type' => $validator->mime($upload), 'file_size' => $upload->getSize(), 'version' => $version, 'is_current' => true]);
                $event = $version === 1 ? 'SUBMISSION_OUTPUT_UPLOADED' : 'SUBMISSION_OUTPUT_REPLACED';
                app(AuditRecorder::class)->record($event, $actor, $file, $submission->division_id, ['version' => $version]);
                $submission->histories()->create(['user_id' => $actor->id, 'action' => $event, 'from_status' => $submission->status, 'to_status' => $submission->status]);
                app(SyncAdministrativeDocumentsAction::class)->execute($submission, $actor);

                return $file;
            });
        } catch (Throwable $exception) {
            if (is_string($path)) {
                Storage::disk('submissions')->delete($path);
            }
            throw $exception;
        }
    }
}
