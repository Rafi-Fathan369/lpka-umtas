<?php

namespace App\Http\Controllers\Ai;

use App\Actions\Ai\SaveKnowledgeSourceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\KnowledgeSourceRequest;
use App\Models\AiUsageLog;
use App\Models\KnowledgeSource;
use App\Models\User;
use App\Services\Ai\AiRegistry;
use App\Services\Ai\KnowledgeCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AiManagementController extends Controller
{
    public function index(Request $request, AiRegistry $registry, KnowledgeCatalog $catalog): View
    {
        Gate::authorize('manageAi');
        $type = $request->query('type', 'page');
        abort_unless(is_string($type) && in_array($type, KnowledgeCatalog::TYPES, true), 422);

        return view('ai.management', ['registry' => $registry, 'sources' => KnowledgeSource::orderByDesc('id')->paginate(20, ['*'], 'sources_page'),
            'sourceCount' => KnowledgeSource::count(), 'indexedCount' => KnowledgeSource::where('is_active', true)->where('index_status', 'INDEXED')->count(),
            'logs' => AiUsageLog::orderByDesc('id')->paginate(30, ['*'], 'logs_page'), 'type' => $type, 'candidates' => $catalog->candidates($type)]);
    }

    public function save(KnowledgeSourceRequest $request, SaveKnowledgeSourceAction $action, ?KnowledgeSource $source = null): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $action->execute($user, $request->string('source_type')->toString(), $request->integer('source_id'), $request->boolean('is_active'), $source);

        return to_route('ai.management')->with('status', 'Kelayakan sumber disimpan. Sumber aktif dijadwalkan untuk indeks ulang.');
    }
}
