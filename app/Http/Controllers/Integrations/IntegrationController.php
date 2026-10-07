<?php

namespace App\Http\Controllers\Integrations;

use App\Actions\Integrations\RequestProfileSyncAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Integrations\IntegrationIndexRequest;
use App\Http\Requests\Integrations\RequestProfileSyncRequest;
use App\Models\IntegrationLog;
use App\Models\User;
use App\Services\Integrations\IntegrationQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class IntegrationController extends Controller
{
    public function index(IntegrationIndexRequest $request, IntegrationQuery $query): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('integrations.index', $query->execute($user, $request->validated()));
    }

    public function show(IntegrationLog $log): View
    {
        Gate::authorize('view', $log);

        return view('integrations.show', ['log' => $log]);
    }

    public function sync(RequestProfileSyncRequest $request, RequestProfileSyncAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $data = $request->validated();
        $action->execute($actor, User::whereKey($data['user_id'])->firstOrFail(), $data['integration'], $data['request_id']);

        return to_route('integrations.index')->with('status', 'Permintaan pemeriksaan profil tercatat. Data akun dan hak akses tidak diubah.');
    }
}
