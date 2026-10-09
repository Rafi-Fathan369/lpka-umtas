<?php

namespace App\Http\Controllers\ServiceMaster;

use App\Actions\Services\ChangeServiceLifecycleAction;
use App\Enums\ServiceFormProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceMaster\ServiceTypeRequest;
use App\Models\Division;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ServiceTypeController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ServiceType::class);

        return view('service-master.index', [
            'services' => ServiceType::with(['division', 'requirements', 'workflowSteps'])->orderBy('name')->paginate(15),
            'divisions' => Division::active()->orderBy('name')->get(),
            'configured' => ServiceType::whereIn('form_profile', [ServiceFormProfile::LPJ->value, ServiceFormProfile::ORMAWA_SK->value, ServiceFormProfile::CORRESPONDENCE->value])->with(['division', 'requirements', 'workflowSteps'])->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', ServiceType::class);

        return view('service-master.service-form', [
            'service' => new ServiceType,
            'divisions' => Division::orderBy('name')->get(),
        ]);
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
            'divisions' => Division::orderBy('name')->get(),
        ]);
    }

    public function update(ServiceTypeRequest $request, ServiceType $serviceType): RedirectResponse
    {
        DB::transaction(fn () => ServiceType::whereKey($serviceType->id)->lockForUpdate()->firstOrFail()->update($request->validated()));

        return to_route('services.edit', $serviceType)->with('status', 'Konfigurasi layanan berhasil disimpan.');
    }

    public function lifecycle(Request $request, ServiceType $serviceType, string $operation, ChangeServiceLifecycleAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($actor, $serviceType, $operation);

        return to_route('services.index')->with('status', 'Status layanan berhasil diperbarui; riwayat dipertahankan.');
    }
}
