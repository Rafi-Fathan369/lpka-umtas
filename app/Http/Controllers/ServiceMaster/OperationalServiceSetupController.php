<?php

namespace App\Http\Controllers\ServiceMaster;

use App\Actions\Services\SetupRevisionV2ServicesAction;
use App\Enums\ServiceFormProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceMaster\SetupRevisionV2ServicesRequest;
use App\Models\Division;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class OperationalServiceSetupController extends Controller
{
    public function index(): View
    {
        Gate::authorize('create', ServiceType::class);

        return view('service-master.operational-setup', ['divisions' => Division::active()->orderBy('name')->get(['id', 'code', 'name']), 'configured' => ServiceType::whereIn('form_profile', [ServiceFormProfile::LPJ->value, ServiceFormProfile::ORMAWA_SK->value, ServiceFormProfile::CORRESPONDENCE->value])->with(['division', 'requirements', 'workflowSteps'])->get()]);
    }

    public function store(SetupRevisionV2ServicesRequest $request, SetupRevisionV2ServicesAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return to_route('services.operational-setup')->with('setup_messages', $action->execute($actor, $request->validated()));
    }
}
