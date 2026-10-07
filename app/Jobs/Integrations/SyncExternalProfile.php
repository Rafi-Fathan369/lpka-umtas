<?php

namespace App\Jobs\Integrations;

use App\DTOs\Integrations\IntegrationResult;
use App\Models\IntegrationLog;
use App\Models\User;
use App\Services\Integrations\IntegrationAccess;
use App\Services\Integrations\IntegrationLogRecorder;
use App\Services\Integrations\IntegrationRegistry;
use App\Services\Integrations\IntegrationRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SyncExternalProfile implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public bool $failOnTimeout = true;

    public function __construct(public readonly int $integrationLogId)
    {
        $this->onQueue('integrations');
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(IntegrationRunner $runner, IntegrationRegistry $registry, IntegrationAccess $access): void
    {
        $runner->execute($this->integrationLogId, function (IntegrationLog $log) use ($registry, $access): IntegrationResult {
            if (! in_array($log->integration, ['siakad', 'tracer'], true)
                || ! in_array($log->operation, IntegrationLogRecorder::OPERATIONS[$log->integration], true) || ! $registry->state($log->integration)->enabled) {
                return new IntegrationResult('SKIPPED', 'DISABLED');
            }
            $actor = $log->requester;
            if (! $actor || ! $access->administer($actor)) {
                return new IntegrationResult('SKIPPED', 'AUTHORIZATION_REVOKED');
            }
            $user = $log->subject_type === 'User' ? User::find($log->subject_id) : null;
            if (! $user || ! $user->canAccessApplication()) {
                return new IntegrationResult('SKIPPED', 'SUBJECT_UNAVAILABLE');
            }
            if (! $user->nim) {
                return new IntegrationResult('SKIPPED', 'IDENTIFIER_UNAVAILABLE');
            }
            // Deliberately read-only until institution-approved synchronization rules exist.
            $data = $log->integration === 'siakad' ? $registry->student()->findStudentByNim($user->nim) : $registry->alumni()->findAlumniByNim($user->nim);

            return new IntegrationResult(found: $data !== null);
        });
    }

    public function failed(?Throwable $exception): void
    {
        app(IntegrationLogRecorder::class)->fail($this->integrationLogId, 'JOB_FAILED');
    }
}
