<?php

namespace App\Actions\Correspondence;

use App\Actions\Agendas\SaveAgendaAction;
use App\Models\Agenda;
use App\Models\LetterDetail;
use App\Models\Submission;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CreateLetterAgendaAction
{
    /** @param array<string, mixed> $data */
    public function execute(LetterDetail $letter, User $actor, array $data): Agenda
    {
        return DB::transaction(function () use ($letter, $actor, $data): Agenda {
            $root = Submission::whereKey($letter->submission_id)->lockForUpdate()->firstOrFail();
            $letter = LetterDetail::whereKey($letter->id)->lockForUpdate()->firstOrFail();
            $letter->setRelation('submission', $root);
            $root->setRelation('letterDetail', $letter);
            Gate::forUser($actor)->authorize('convert', $letter);
            $existing = Agenda::withTrashed()->where('source_submission_id', $root->id)->first();
            if ($existing) {
                if ($existing->trashed()) {
                    throw ValidationException::withMessages(['agenda' => 'Agenda sumber sudah dihapus. Hubungi administrator.']);
                }
                Gate::forUser($actor)->authorize('view', $existing);

                return $existing;
            }
            if (isset($data['file']) || isset($data['source_submission_id'])) {
                throw ValidationException::withMessages(['file' => 'PDF sumber tidak disalin. Lampiran agenda ditinjau secara terpisah.']);
            }
            $agenda = app(SaveAgendaAction::class)->execute(null, $actor, $data);
            $agenda->source_submission_id = $root->id;
            $agenda->save();
            app(AuditRecorder::class)->record('LETTER_AGENDA_LINKED', $actor, $agenda, $agenda->division_id);

            return $agenda;
        });
    }
}
