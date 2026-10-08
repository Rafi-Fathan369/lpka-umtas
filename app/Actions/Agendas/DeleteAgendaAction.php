<?php

namespace App\Actions\Agendas;

use App\Models\Agenda;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteAgendaAction
{
    public function __construct(private AuditRecorder $audit) {}

    public function execute(Agenda $agenda, User $actor): void
    {
        DB::transaction(function () use ($agenda, $actor): void {
            $record = Agenda::whereKey($agenda->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('delete', $record);
            $record->delete();
            $this->audit->record('AGENDA_DELETED', $actor, $record, $record->division_id);
        });
    }
}
