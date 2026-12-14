<?php

namespace App\Http\Controllers\ServiceMaster;

use App\Actions\Services\ChangeServiceLifecycleAction;
use App\Enums\ServiceFormProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceMaster\ServiceIndexRequest;
use App\Http\Requests\ServiceMaster\ServiceLifecycleRequest;
use App\Http\Requests\ServiceMaster\ServiceTypeRequest;
use App\Models\Division;
use App\Models\ServiceType;
use App\Models\User;
use App\Services\PublicWebsite\ServiceIntakeAvailability;
use App\Services\ServiceMaster\ServiceManagementQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ServiceTypeController extends Controller
{
    public function index(ServiceIndexRequest $request, ServiceManagementQuery $management): View
    {
        Gate::authorize('viewAny', ServiceType::class);

        $filters = $request->validated();
        $summary = $management->summary();
        $query = ServiceType::with(['division', 'requirements', 'workflowSteps'])->withCount('workflowSteps');
        if (! empty($filters['q'])) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->where(fn ($query) => $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("code LIKE ? ESCAPE '!'", [$pattern]));
        }
        if (! empty($filters['division_id'])) {
            $query->where('division_id', $filters['division_id']);
        }
        if (($filters['status'] ?? '') === 'active') {
            $query->where('is_active', true)->whereNull('archived_at');
        } elseif (($filters['status'] ?? '') === 'inactive') {
            $query->where('is_active', false)->whereNull('archived_at');
        } elseif (($filters['status'] ?? '') === 'archived') {
            $query->whereNotNull('archived_at');
        }
        if (($filters['readiness'] ?? '') === 'ready') {
            $query->whereIn('id', array_keys(array_filter($summary['readiness'])));
        } elseif (($filters['readiness'] ?? '') === 'configuration') {
            $query->whereIn('id', $summary['configuration_ids']);
        }
        if (in_array($filters['access'] ?? '', ['guest', 'account'], true)) {
            $query->internal()->where('allow_guest', $filters['access'] === 'guest');
        } elseif (($filters['access'] ?? '') === 'external') {
            $query->where('submission_method', 'EXTERNAL_LINK');
        }

        return view('service-master.index', [
            'services' => $query->orderBy('name')->paginate(15)->withQueryString(),
            'summary' => $summary, 'filters' => $filters,
            'divisions' => Division::active()->orderBy('name')->get(),
            'configured' => ServiceType::whereIn('form_profile', [ServiceFormProfile::ORMAWA_SK->value, ServiceFormProfile::CORRESPONDENCE->value])->with(['division', 'requirements', 'workflowSteps'])->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', ServiceType::class);

        return view('service-master.create', ['divisions' => Division::active()->orderBy('name')->get()]);
    }

    public function store(ServiceTypeRequest $request): RedirectResponse
    {
        $service = DB::transaction(fn () => ServiceType::create($request->validated()));

        return to_route('services.edit', $service)->with('status', 'Layanan berhasil dibuat.');
    }

    public function edit(ServiceType $serviceType): View
    {
        Gate::authorize('update', $serviceType);
        $serviceType->load(['division', 'requirements', 'workflowSteps']);

        return view('service-master.service-form', [
            'service' => $serviceType,
            'activeInternalCount' => $serviceType->submissions()->where('submission_method', 'INTERNAL')->whereIn('status', ['DRAFT', 'SUBMITTED', 'IN_REVIEW', 'REVISION_REQUIRED', 'REVISED', 'APPROVED'])->count(),
            'divisions' => Division::orderBy('name')->get(),
        ]);
    }

    public function update(ServiceTypeRequest $request, ServiceType $serviceType): RedirectResponse
    {
        DB::transaction(function () use ($serviceType, $request): void {
            $locked = ServiceType::whereKey($serviceType->id)->lockForUpdate()->firstOrFail();
            $locked->fill($request->validated());
            if ($locked->is_active && $locked->archived_at === null && ($locked->isDirty('submission_method') || $locked->isDirty('is_active'))) {
                if (! app(ServiceIntakeAvailability::class)->ready($locked)) {
                    throw ValidationException::withMessages(['service' => app(ServiceIntakeAvailability::class)->missing($locked)]);
                }
            }
            $locked->save();
        });

        return to_route('services.edit', $serviceType)->with('status', 'Konfigurasi layanan berhasil disimpan.');
    }

    public function lifecycle(ServiceLifecycleRequest $request, ServiceType $serviceType, string $operation, ChangeServiceLifecycleAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($actor, $serviceType, $operation);

        return to_route('services.index')->with('status', $operation === 'delete' ? 'Layanan tanpa riwayat beserta konfigurasi miliknya berhasil dihapus permanen.' : 'Status layanan berhasil diperbarui; riwayat dipertahankan.');
    }
}
