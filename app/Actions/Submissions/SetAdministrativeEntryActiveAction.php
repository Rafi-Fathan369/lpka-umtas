<?php

namespace App\Actions\Submissions;

use App\Models\AdministrativeDocumentEntry;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SetAdministrativeEntryActiveAction
{
    public function execute(AdministrativeDocumentEntry $entry, User $actor, bool $active): void
    {
        DB::transaction(function () use ($entry, $actor, $active): void {
            $entry = AdministrativeDocumentEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('update', $entry);
            if ($entry->is_active === $active) {
                return;
            }
            $entry->update(['is_active' => $active]);
            app(AuditRecorder::class)->record('ADMINISTRATIVE_DOCUMENT_STATE_CHANGED', $actor, $entry, $entry->submission->division_id, ['is_active' => $active]);
        });
    }
}
