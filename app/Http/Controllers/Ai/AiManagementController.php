<?php

namespace App\Http\Controllers\Ai;

use App\Actions\Ai\PreparePublicAiSourcesAction;
use App\Actions\Ai\SaveAiConfigurationAction;
use App\Actions\Ai\SaveKnowledgeSourceAction;
use App\DTOs\Ai\KnowledgeSnippet;
use App\DTOs\Ai\SourceReference;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\KnowledgeSourceRequest;
use App\Http\Requests\Ai\SaveAiConfigurationRequest;
use App\Models\AiUsageLog;
use App\Models\KnowledgeSource;
use App\Models\User;
use App\Services\Ai\AiRegistry;
use App\Services\Ai\AiRunner;
use App\Services\Ai\KnowledgeCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AiManagementController extends Controller
{
    public function configuration(SaveAiConfigurationRequest $request, SaveAiConfigurationAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($actor, $request->validated());
        $count = $request->boolean('prepare_sources') ? app(PreparePublicAiSourcesAction::class)->execute($actor) : null;

        return to_route('ai.management')->with('status', 'Pengaturan AI disimpan.'.($count === null ? '' : ' '.$count.' sumber publik selesai disiapkan.'));
    }

    public function check(Request $request, AiRunner $runner): RedirectResponse
    {
        Gate::authorize('manageAi');
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $result = $runner->run('faq', $actor, 'Konfirmasi bahwa koneksi bantuan AI tersedia berdasarkan sumber uji.', [
            new KnowledgeSnippet('Ini adalah uji koneksi Asisten LPKA. Koneksi berhasil jika informasi uji ini dapat dibaca.', new SourceReference('Uji koneksi Asisten LPKA', 'page', route('ai.management'))),
        ], '');

        return $result->status === 'SUCCESS'
            ? to_route('ai.management')->with('status', 'Koneksi AI berhasil. Model dapat menjawab dengan format yang digunakan aplikasi.')
            : to_route('ai.management')->withErrors(['connection' => $result->status === 'BLOCKED' ? $result->text : 'Koneksi belum berhasil. Pastikan AI aktif, API key benar, model tersedia, dan kuota API mencukupi.']);
    }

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
        $action->execute($user, $request->string('source_type')->toString(), $request->integer('source_id'), $request->boolean('is_active'), $source, synchronously: $request->boolean('index_now'));

        return to_route('ai.management')->with('status', $request->boolean('index_now') ? 'Sumber disimpan. Periksa status indeks pada daftar sumber.' : 'Kelayakan sumber disimpan. Sumber aktif dijadwalkan untuk indeks ulang.');
    }
}
