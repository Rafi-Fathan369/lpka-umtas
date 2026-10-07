<?php

namespace App\Services\Integrations;

use App\DTOs\Integrations\IntegrationResult;
use App\Exceptions\IntegrationExecutionFailed;
use App\Models\IntegrationLog;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

class IntegrationRunner
{
    public const MAX_ATTEMPTS = 3;

    public function __construct(private IntegrationLogRecorder $recorder) {}

    /** @param Closure(IntegrationLog): IntegrationResult $operation */
    public function execute(int $id, Closure $operation): void
    {
        $log = DB::transaction(function () use ($id): ?IntegrationLog {
            $log = IntegrationLog::whereKey($id)->lockForUpdate()->first();
            if (! $log || $log->status !== 'PENDING' || $log->reserved_until?->isFuture()) {
                return null;
            }
            if ($log->attempt_count >= self::MAX_ATTEMPTS) {
                $this->recorder->fail($id, 'JOB_FAILED');

                return null;
            }
            $log->update(['attempt_count' => $log->attempt_count + 1, 'started_at' => $log->started_at ?? now(), 'reserved_until' => now()->addSeconds(45)]);

            return $log;
        });
        if (! $log) {
            return;
        }
        try {
            $result = $operation($log);
        } catch (Throwable) {
            IntegrationLog::whereKey($id)->where('attempt_count', $log->attempt_count)->update([
                'status' => $log->attempt_count >= self::MAX_ATTEMPTS ? 'FAILED' : 'PENDING',
                'finished_at' => $log->attempt_count >= self::MAX_ATTEMPTS ? now() : null,
                'error_code' => 'PROVIDER_ERROR', 'reserved_until' => null,
            ]);
            throw new IntegrationExecutionFailed;
        }
        $metadata = $this->recorder->sanitize($log->metadata ?? []);
        if ($result->found !== null) {
            $metadata['found'] = $result->found;
        }
        IntegrationLog::whereKey($id)->where('attempt_count', $log->attempt_count)->update([
            'status' => $result->status, 'error_code' => isset(IntegrationLogRecorder::ERRORS[$result->code ?? '']) ? $result->code : null,
            'finished_at' => now(), 'reserved_until' => null, 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
        ]);
    }
}
