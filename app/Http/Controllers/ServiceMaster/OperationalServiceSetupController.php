<?php

namespace App\Http\Controllers\ServiceMaster;

use App\Actions\Services\SetupRevisionV2ServicesAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceMaster\SetupRevisionV2ServicesRequest;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class OperationalServiceSetupController extends Controller
{
    public function index(): RedirectResponse
    {
        Gate::authorize('create', ServiceType::class);

        return to_route('services.index');
    }

    public function store(SetupRevisionV2ServicesRequest $request, SetupRevisionV2ServicesAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return to_route('services.index')->with('setup_messages', $action->execute($actor, $request->validated()));
    }
}
