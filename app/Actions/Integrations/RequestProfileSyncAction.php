<?php

namespace App\Actions\Integrations;

use App\Jobs\Integrations\SyncExternalProfile;
use App\Models\IntegrationLog;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Integrations\IntegrationLogRecorder;
use App\Services\Integrations\IntegrationRegistry;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class RequestProfileSyncAction
{
    public function __construct(private IntegrationRegistry $registry, private IntegrationLogRecorder $recorder, private AuditRecorder $audit) {}

    public function execute(User $actor, User $subject, string $integration, string $requestId): IntegrationLog
    {
        Gate::forUser($actor)->authorize('manageIntegrations');
        if (! in_array($integration, ['siakad', 'tracer'], true) || ! $this->registry->state($integration)->enabled) {
            throw ValidationException::withMessages(['integration' => 'Provider belum tersedia untuk pemeriksaan profil.']);
        }
        if (! $subject->canAccessApplication() || ! $subject->nim || ! Str::isUuid($requestId)) {
            throw ValidationException::withMessages(['user_id' => 'Akun aktif dengan NIM dan kunci permintaan valid diperlukan.']);
        }

        return DB::transaction(function () use ($actor, $subject, $integration, $requestId): IntegrationLog {
            $log = $this->recorder->start($integration, $integration === 'siakad' ? 'student_lookup' : 'alumni_lookup', hash('sha256', $integration.':'.$actor->id.':'.$subject->id.':'.$requestId), $subject, $actor);
            if ($log->wasRecentlyCreated) {
                $this->audit->record('INTEGRATION_SYNC_REQUESTED', $actor, $subject, $subject->division_id, ['integration' => $integration]);
                DB::afterCommit(function () use ($log): void {
                    try {
                        Bus::dispatch(new SyncExternalProfile($log->id));
                    } catch (Throwable) {
                        $this->recorder->fail($log->id, 'QUEUE_UNAVAILABLE');
                    }
                });
            }

            return $log;
        });
    }
}
