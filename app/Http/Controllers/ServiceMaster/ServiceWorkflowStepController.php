<?php

namespace App\Http\Controllers\ServiceMaster;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceMaster\ServiceWorkflowStepRequest;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ServiceWorkflowStepController extends Controller
{
    public function create(ServiceType $serviceType): View
    {
        Gate::authorize('view', $serviceType);
        Gate::authorize('create', ServiceWorkflowStep::class);

        return view('service-master.workflow-form', [
            'service' => $serviceType, 'workflowStep' => new ServiceWorkflowStep, 'roles' => ServiceWorkflowStep::ROLES,
        ]);
    }

    public function store(ServiceWorkflowStepRequest $request, ServiceType $serviceType): RedirectResponse
    {
        DB::transaction(fn () => $serviceType->workflowSteps()->create($request->validated()));

        return to_route('services.edit', $serviceType)->with('status', 'Tahap workflow berhasil ditambahkan.');
    }

    public function edit(ServiceType $serviceType, ServiceWorkflowStep $workflowStep): View
    {
        Gate::authorize('update', $workflowStep);

        return view('service-master.workflow-form', [
            'service' => $serviceType, 'workflowStep' => $workflowStep, 'roles' => ServiceWorkflowStep::ROLES,
        ]);
    }

    public function update(ServiceWorkflowStepRequest $request, ServiceType $serviceType, ServiceWorkflowStep $workflowStep): RedirectResponse
    {
        DB::transaction(fn () => $workflowStep->update($request->validated()));

        return to_route('services.edit', $serviceType)->with('status', 'Tahap workflow berhasil disimpan.');
    }

    public function destroy(ServiceType $serviceType, ServiceWorkflowStep $workflowStep): RedirectResponse
    {
        Gate::authorize('delete', $workflowStep);
        DB::transaction(fn () => $workflowStep->delete());

        return to_route('services.edit', $serviceType)->with('status', 'Tahap workflow berhasil dihapus.');
    }
}
