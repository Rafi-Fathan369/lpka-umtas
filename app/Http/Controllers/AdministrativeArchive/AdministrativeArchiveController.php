<?php

namespace App\Http\Controllers\AdministrativeArchive;

use App\Actions\Submissions\SetAdministrativeEntryActiveAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdministrativeArchive\ArchiveIndexRequest;
use App\Http\Requests\AdministrativeArchive\SaveArchiveEntryRequest;
use App\Models\AdministrativeDocumentEntry;
use App\Models\InternalTask;
use App\Models\User;
use App\Services\AdministrativeArchive\AdministrativeArchiveQuery;
use App\Services\InternalTasks\InternalTaskQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

class AdministrativeArchiveController extends Controller
{
    public function index(ArchiveIndexRequest $request, AdministrativeArchiveQuery $query): View
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $filters = $request->validated();
        $canSubmissions = Gate::allows('viewAny', AdministrativeDocumentEntry::class);
        $canOutgoing = Gate::allows('viewAny', InternalTask::class);
        $tab = $filters['tab'] ?? (($filters['kind'] ?? '') === 'SURAT_KELUAR' || ! $canSubmissions ? 'outgoing' : 'submissions');
        abort_unless($tab === 'outgoing' ? $canOutgoing : $canSubmissions, 403);
        $data = Gate::allows('viewAny', AdministrativeDocumentEntry::class) ? $query->execute($actor, $filters)
            : ['entries' => new LengthAwarePaginator([], 0, 20), 'ormawas' => collect(), 'divisions' => collect(), 'filters' => $filters];
        $data['outgoing'] = Gate::allows('viewAny', InternalTask::class) ? app(InternalTaskQuery::class)->outgoing($actor, $filters) : null;

        return view('administrative-archive.index', $data + compact('tab', 'canSubmissions', 'canOutgoing'));
    }

    public function update(SaveArchiveEntryRequest $request, AdministrativeDocumentEntry $entry, SetAdministrativeEntryActiveAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($entry, $actor, $request->boolean('is_active'));

        return to_route('administrative-archive.index')->with('status', 'Status indeks arsip diperbarui.');
    }

    public function download(AdministrativeDocumentEntry $entry): RedirectResponse
    {
        Gate::authorize('view', $entry);

        return $entry->submission_file_id ? to_route('submissions.files.download', $entry->submission_file_id) : to_route('submissions.outputs.download', $entry->submission_output_file_id);
    }
}
