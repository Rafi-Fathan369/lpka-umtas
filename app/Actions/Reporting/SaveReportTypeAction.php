<?php

namespace App\Actions\Reporting;

use App\Models\ReportType;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SaveReportTypeAction
{
    /** @param array<string, mixed> $data */
    public function execute(?ReportType $type, User $actor, array $data): ReportType
    {
        return DB::transaction(function () use ($type, $actor, $data): ReportType {
            $record = $type === null ? new ReportType : ReportType::whereKey($type->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize($record->exists ? 'update' : 'create', $record->exists ? $record : ReportType::class);
            $record->fill($data)->save();
            app(AuditRecorder::class)->record('REPORT_TYPE_SAVED', $actor, $record, metadata: ['is_active' => $record->is_active]);

            return $record;
        });
    }
}
