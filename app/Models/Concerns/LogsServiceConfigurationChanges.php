<?php

namespace App\Models\Concerns;

use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

trait LogsServiceConfigurationChanges
{
    public static function bootLogsServiceConfigurationChanges(): void
    {
        $record = function (Model $model, string $action): void {
            $divisionId = $model instanceof ServiceType ? $model->division_id : (($model instanceof ServiceRequirement || $model instanceof ServiceWorkflowStep) ? $model->serviceType->division_id : null);
            app(AuditRecorder::class)->record($action, Auth::user() instanceof User ? Auth::user() : null, $model, $divisionId);
            $context = [
                'actor_id' => Auth::id(),
                'subject_type' => $model::class,
                'subject_id' => $model->getKey(),
                'attributes' => array_diff_key($model->getAttributes(), ['external_url' => true]),
                'changes' => array_diff_key($model->getChanges(), ['external_url' => true]),
            ];

            DB::afterCommit(fn () => Log::notice($action, $context));
        };

        static::saved(fn (Model $model) => $record($model, 'SERVICE_CONFIGURATION_SAVED'));
        static::deleted(fn (Model $model) => $record($model, 'SERVICE_CONFIGURATION_DELETED'));
    }
}
