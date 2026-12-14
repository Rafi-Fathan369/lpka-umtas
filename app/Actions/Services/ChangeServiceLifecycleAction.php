<?php

namespace App\Actions\Services;

use App\Models\ServiceType;
use App\Models\User;
use App\Services\PublicWebsite\ServiceIntakeAvailability;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ChangeServiceLifecycleAction
{
    public function execute(User $actor, ServiceType $service, string $operation): void
    {
        abort_unless(in_array($operation, ['deactivate', 'archive', 'reactivate', 'delete'], true), 404);
        DB::transaction(function () use ($actor, $service, $operation): void {
            $actor = $actor->fresh();
            abort_unless($actor instanceof User && $actor->hasVerifiedEmail(), 403);
            $locked = ServiceType::whereKey($service->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('update', $locked);
            if ($operation === 'delete') {
                if ($reason = $locked->deletionBlockReason()) {
                    throw ValidationException::withMessages(['service' => $reason]);
                }
                Gate::forUser($actor)->authorize('delete', $locked);
                // Configuration belongs exclusively to this unused service; model hooks/audits remain active.
                foreach ($locked->requirements()->lockForUpdate()->get() as $requirement) {
                    $requirement->delete();
                }
                foreach ($locked->workflowSteps()->lockForUpdate()->get() as $step) {
                    $step->delete();
                }
                $locked->delete();

                return;
            }
            $locked->fill(match ($operation) {
                'deactivate' => ['is_active' => false],
                'archive' => ['is_active' => false, 'archived_at' => $locked->archived_at ?? now()],
                default => ['is_active' => true, 'archived_at' => null],
            });
            if ($operation === 'reactivate' && ! app(ServiceIntakeAvailability::class)->ready($locked)) {
                $issues = app(ServiceIntakeAvailability::class)->missing($locked);
                throw ValidationException::withMessages(['service' => $issues ?: ['Periksa status layanan dan bagian penanggung jawab.']]);
            }
            $locked->save();
        });
    }
}
