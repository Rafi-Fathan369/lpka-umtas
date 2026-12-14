<?php

namespace App\Actions\Reporting;

use App\Models\ReportArchive;
use App\Models\ReportType;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Reporting\ReportFileValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class SaveReportArchiveAction
{
    public function __construct(private ReportFileValidator $validator, private AuditRecorder $audit) {}

    /** @param array<string, mixed> $data */
    public function execute(?ReportArchive $archive, User $actor, array $data): ReportArchive
    {
        $path = null;
        try {
            return DB::transaction(function () use ($archive, $actor, $data, &$path): ReportArchive {
                $record = $archive === null ? new ReportArchive : ReportArchive::whereKey($archive->id)->lockForUpdate()->firstOrFail();
                $creating = ! $record->exists;
                Gate::forUser($actor)->authorize($creating ? 'create' : 'update', $creating ? ReportArchive::class : $record);
                $previousDivision = $record->division_id;
                if (isset($data['report_type_id'])) {
                    $type = ReportType::whereKey($data['report_type_id'])->lockForUpdate()->firstOrFail();
                    if (! $type->is_active && ($creating || $record->report_type_id !== $type->id)) {
                        throw ValidationException::withMessages(['report_type_id' => 'Jenis laporan tidak aktif.']);
                    }
                }
                $record->fill(array_intersect_key($data, array_flip($record->getFillable())));
                Gate::forUser($actor)->authorize('manageScope', [ReportArchive::class, $record->division_id]);
                if ($creating) {
                    $record->uploader()->associate($actor);
                }
                $metadataChanged = $record->isDirty();
                $record->save();
                if ($creating || $metadataChanged) {
                    $this->audit->record($creating ? 'REPORT_ARCHIVE_CREATED' : 'REPORT_ARCHIVE_UPDATED', $actor, $record, $record->division_id,
                        ['from_division_id' => $previousDivision, 'to_division_id' => $record->division_id, 'is_active' => $record->is_active]);
                }
                $upload = $data['file'] ?? null;
                if ($upload instanceof UploadedFile) {
                    $this->validator->validate($upload);
                    $version = (int) $record->files()->max('version') + 1;
                    $path = Storage::disk('report_archives')->putFileAs('archives/'.$record->id, $upload, bin2hex(random_bytes(20)).'.'.strtolower($upload->getClientOriginalExtension()), ['visibility' => 'private']);
                    if ($path === false) {
                        throw new RuntimeException('Penyimpanan arsip gagal.');
                    }
                    $record->files()->where('is_current', true)->update(['is_current' => false]);
                    $file = $record->files()->make(['original_name' => preg_replace('/[\x00-\x1F\x7F]/', '', basename(str_replace('\\', '/', $upload->getClientOriginalName()))),
                        'stored_name' => basename($path), 'file_path' => $path, 'mime_type' => $this->validator->mime($upload), 'file_size' => $upload->getSize(), 'version' => $version, 'is_current' => true]);
                    $file->uploader()->associate($actor);
                    $file->save();
                    $this->audit->record($version === 1 ? 'REPORT_FILE_UPLOADED' : 'REPORT_FILE_REPLACED', $actor, $file, $record->division_id, ['version' => $version, 'file_size' => $file->file_size]);
                } elseif ($creating) {
                    throw ValidationException::withMessages(['file' => 'Berkas laporan wajib diunggah.']);
                }

                return $record;
            });
        } catch (Throwable $exception) {
            if (is_string($path)) {
                Storage::disk('report_archives')->delete($path);
            }
            throw $exception;
        }
    }
}
