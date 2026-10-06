<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

trait LogsServiceConfigurationChanges
{
    public static function bootLogsServiceConfigurationChanges(): void
    {
        $record = function (Model $model, string $action): void {
            $context = [
                'actor_id' => Auth::id(),
                'subject_type' => $model::class,
                'subject_id' => $model->getKey(),
                'attributes' => $model->getAttributes(),
                'changes' => $model->getChanges(),
            ];

            DB::afterCommit(fn () => Log::notice($action, $context));
        };

        static::saved(fn (Model $model) => $record($model, 'SERVICE_CONFIGURATION_SAVED'));
        static::deleted(fn (Model $model) => $record($model, 'SERVICE_CONFIGURATION_DELETED'));
    }
}
