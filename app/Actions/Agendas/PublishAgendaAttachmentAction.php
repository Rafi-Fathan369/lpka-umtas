<?php

namespace App\Actions\Agendas;

use App\Models\Agenda;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PublishAgendaAttachmentAction
{
    public function __construct(private AuditRecorder $audit) {}

    public function execute(Agenda $agenda, User $actor, int $currentFileId, bool $publish): Agenda
    {
        return DB::transaction(function () use ($agenda, $actor, $currentFileId, $publish): Agenda {
            $record = Agenda::whereKey($agenda->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('publish', $record);
            $file = $record->currentFile;
            if (! $file || $file->id !== $currentFileId) {
                throw ValidationException::withMessages(['current_file_id' => 'Versi lampiran telah berubah. Tinjau versi terkini terlebih dahulu.']);
            }
            if ($publish && ! $record->isPublished()) {
                throw ValidationException::withMessages(['attachment_is_public' => 'Lampiran hanya dapat dipublikasikan pada agenda publik yang aktif.']);
            }
            if ($record->attachment_is_public !== $publish) {
                $record->attachment_is_public = $publish;
                $record->updater()->associate($actor);
                $record->save();
                $this->audit->record('AGENDA_ATTACHMENT_PUBLICATION_CHANGED', $actor, $record, $record->division_id, ['version' => $file->version, 'is_active' => $publish]);
            }

            return $record;
        });
    }
}
