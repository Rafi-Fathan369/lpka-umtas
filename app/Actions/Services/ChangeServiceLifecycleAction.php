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
            $locked = ServiceType::whereKey($service->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('update', $locked);
            if ($operation === 'delete') {
                if (! $locked->canSafelyDelete()) {
                    throw ValidationException::withMessages(['service' => 'Layanan memiliki pengajuan atau konfigurasi terkait. Gunakan nonaktif/arsip; hapus konfigurasi hanya jika aman.']);
                }
                Gate::forUser($actor)->authorize('delete', $locked);
                $locked->delete();

                return;
            }
            $locked->fill(match ($operation) {
                'deactivate' => ['is_active' => false],
                'archive' => ['is_active' => false, 'archived_at' => $locked->archived_at ?? now()],
                default => ['is_active' => true, 'archived_at' => null],
            });
            if ($operation === 'reactivate' && ! app(ServiceIntakeAvailability::class)->ready($locked)) {
                throw ValidationException::withMessages(['service' => 'Lengkapi bagian, jalur, persyaratan dan workflow sebelum reaktivasi.']);
            }
            $locked->save();
        });
    }
}
