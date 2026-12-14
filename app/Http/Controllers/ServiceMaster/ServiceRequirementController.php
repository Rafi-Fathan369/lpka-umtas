<?php

namespace App\Http\Controllers\ServiceMaster;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceMaster\ServiceRequirementRequest;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ServiceRequirementController extends Controller
{
    public function create(ServiceType $serviceType): View
    {
        Gate::authorize('view', $serviceType);
        Gate::authorize('create', ServiceRequirement::class);

        return view('service-master.requirement-form', [
            'service' => $serviceType, 'requirement' => new ServiceRequirement, 'extensions' => ServiceRequirement::EXTENSIONS,
        ]);
    }

    public function store(ServiceRequirementRequest $request, ServiceType $serviceType): RedirectResponse
    {
        DB::transaction(fn () => ServiceType::whereKey($serviceType->id)->lockForUpdate()->firstOrFail()->requirements()->create($request->validated()));

        return to_route('services.edit', $serviceType)->with('status', 'Persyaratan berhasil ditambahkan.');
    }

    public function edit(ServiceType $serviceType, ServiceRequirement $requirement): View
    {
        Gate::authorize('update', $requirement);

        return view('service-master.requirement-form', [
            'service' => $serviceType, 'requirement' => $requirement, 'extensions' => ServiceRequirement::EXTENSIONS,
        ]);
    }

    public function update(ServiceRequirementRequest $request, ServiceType $serviceType, ServiceRequirement $requirement): RedirectResponse
    {
        DB::transaction(function () use ($serviceType, $requirement, $request): void {
            ServiceType::whereKey($serviceType->id)->lockForUpdate()->firstOrFail();
            $requirement->fresh()->update($request->validated());
        });

        return to_route('services.edit', $serviceType)->with('status', 'Persyaratan berhasil disimpan.');
    }

    public function destroy(ServiceType $serviceType, ServiceRequirement $requirement): RedirectResponse
    {
        Gate::authorize('delete', $requirement);
        DB::transaction(function () use ($serviceType, $requirement): void {
            ServiceType::whereKey($serviceType->id)->lockForUpdate()->firstOrFail();
            $requirement->fresh()->delete();
        });

        return to_route('services.edit', $serviceType)->with('status', 'Persyaratan berhasil dihapus.');
    }
}
