<?php

namespace App\Http\Controllers\ServiceMaster;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceMaster\ServiceTypeRequest;
use App\Models\Division;
use App\Models\ServiceType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ServiceTypeController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ServiceType::class);

        return view('service-master.index', [
            'services' => ServiceType::with('division')->orderBy('name')->paginate(15),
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
}
