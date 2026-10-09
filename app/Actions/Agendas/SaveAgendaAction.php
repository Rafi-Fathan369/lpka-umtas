<?php

namespace App\Actions\Agendas;

use App\Models\Agenda;
use App\Models\User;
use App\Services\Agendas\AgendaAttachmentValidator;
use App\Services\Agendas\AgendaInput;
use App\Services\Audit\AuditRecorder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class SaveAgendaAction
{
    public function __construct(private AgendaInput $input, private AgendaAttachmentValidator $validator, private AuditRecorder $audit) {}

    /** @param array<string, mixed> $data */
    public function execute(?Agenda $agenda, User $actor, array $data): Agenda
    {
        $path = null;
        try {
            return DB::transaction(function () use ($agenda, $actor, $data, &$path): Agenda {
                $record = $agenda ? Agenda::whereKey($agenda->id)->lockForUpdate()->firstOrFail() : new Agenda;
                $creating = ! $record->exists;
                Gate::forUser($actor)->authorize($creating ? 'create' : 'update', $creating ? Agenda::class : $record);
                $oldVisibility = $record->visibility;
                $oldActive = $record->is_active;
                $oldPublic = $record->attachment_is_public;
                $oldDivision = $record->division_id;
                // File-only replacement preserves all agenda metadata.
                if ($creating || count(array_diff(array_keys($data), ['file'])) > 0) {
                    $record->fill($this->input->attributes($data, $creating ? null : $record));
                    Gate::forUser($actor)->authorize('manageScope', [Agenda::class, $record->division_id]);
                    if ($record->isPublished()) {
                        Gate::forUser($actor)->authorize('publish', $record);
                    }
                }
                $changed = $record->isDirty();
                if ($creating) {
                    $record->creator()->associate($actor);
                }
                if ($creating || $changed) {
                    $record->updater()->associate($actor);
                    $record->save();
                    $this->audit->record($creating ? 'AGENDA_CREATED' : 'AGENDA_UPDATED', $actor, $record, $record->division_id, ['from_division_id' => $oldDivision, 'to_division_id' => $record->division_id]);
                    if (! $creating && $oldVisibility !== $record->visibility) {
                        $this->audit->record('AGENDA_VISIBILITY_CHANGED', $actor, $record, $record->division_id, ['visibility' => $record->visibility->value]);
                    }
                    if (! $creating && $oldActive !== $record->is_active) {
                        $this->audit->record('AGENDA_STATE_CHANGED', $actor, $record, $record->division_id, ['is_active' => $record->is_active]);
                    }
                }
                $upload = $data['file'] ?? null;
                if ($upload instanceof UploadedFile) {
                    $this->validator->validate($upload);
                    $version = (int) $record->fileVersions()->max('version') + 1;
                    $path = Storage::disk('agenda_attachments')->putFileAs('agendas/'.$record->id, $upload, bin2hex(random_bytes(20)).'.pdf', ['visibility' => 'private']);
                    if ($path === false) {
                        throw new RuntimeException('Penyimpanan lampiran gagal.');
                    }
                    $record->fileVersions()->where('is_current', true)->update(['is_current' => false]);
                    $file = $record->fileVersions()->make(['original_name' => preg_replace('/[\x00-\x1F\x7F]/', '', basename(str_replace('\\', '/', $upload->getClientOriginalName()))), 'stored_name' => basename($path), 'file_path' => $path, 'mime_type' => 'application/pdf', 'file_size' => $upload->getSize(), 'version' => $version, 'is_current' => true]);
                    $file->uploader()->associate($actor);
                    $file->save();
                    $record->attachment_is_public = false;
                    $record->updater()->associate($actor);
                    $record->save();
                    $this->audit->record($version === 1 ? 'AGENDA_FILE_UPLOADED' : 'AGENDA_FILE_REPLACED', $actor, $file, $record->division_id, ['version' => $version, 'file_size' => $file->file_size]);
                }
                if ($oldPublic && ! $record->attachment_is_public) {
                    $this->audit->record('AGENDA_ATTACHMENT_PUBLICATION_CHANGED', $actor, $record, $record->division_id, ['is_active' => false]);
                }

                return $record->refresh();
            });
        } catch (Throwable $exception) {
            if (is_string($path)) {
                Storage::disk('agenda_attachments')->delete($path);
            }
            throw $exception;
        }
    }
}
