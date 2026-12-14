<?php

namespace App\Http\Controllers\Agendas;

use App\Actions\Agendas\DeleteAgendaAction;
use App\Actions\Agendas\PublishAgendaAttachmentAction;
use App\Actions\Agendas\SaveAgendaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Agendas\AgendaIndexRequest;
use App\Http\Requests\Agendas\PublishAgendaAttachmentRequest;
use App\Http\Requests\Agendas\SaveAgendaRequest;
use App\Http\Requests\Agendas\StoreAgendaAttachmentRequest;
use App\Models\Agenda;
use App\Models\Division;
use App\Models\Submission;
use App\Models\User;
use App\Policies\AgendaPolicy;
use App\Services\Agendas\AgendaCalendarQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AgendaController extends Controller
{
    public function index(AgendaIndexRequest $request, AgendaCalendarQuery $query): View
    {
        $actor = $this->actor($request);
        $divisions = Division::query();
        if ($actor->hasRole('kepala_bagian')) {
            $divisions->whereKey($actor->division_id);
        }

        return view('agendas.index', $query->execute($request->validated(), $actor) + ['divisions' => $divisions->orderBy('name')->get(['id', 'name'])]);
    }

    public function create(): View
    {
        Gate::authorize('create', Agenda::class);

        return $this->form(new Agenda);
    }

    public function edit(Agenda $agenda): View
    {
        Gate::authorize('update', $agenda);

        return $this->form($agenda);
    }

    private function form(Agenda $agenda): View
    {
        $actor = $this->actor(request());
        $divisions = Division::active()->orWhere('id', $agenda->division_id);
        if ($actor->hasRole('kepala_bagian')) {
            $divisions = Division::whereKey($actor->division_id);
            if (! $agenda->exists) {
                $agenda->division_id = $actor->division_id;
            }
        } elseif (! app(AgendaPolicy::class)->administrator($actor)) {
            $divisions = Division::whereRaw('1=0');
        }

        return view('agendas.form', ['agenda' => $agenda, 'divisions' => $divisions->orderBy('name')->get(['id', 'name'])]);
    }

    public function show(Request $request, Agenda $agenda): View
    {
        $actor = $this->actor($request);
        Gate::authorize('viewAny', Agenda::class);
        Gate::authorize('view', $agenda);
        $agenda->load(['division:id,name', 'currentFile']);
        $files = $agenda->fileVersions()->with('uploader:id,name');
        if ($actor->hasRole('kepala_bagian') && ($agenda->division_id === null || $actor->division_id !== $agenda->division_id)) {
            $files->where('is_current', true)->whereRaw($agenda->isPublished() && $agenda->attachment_is_public ? '1=1' : '1=0');
        }
        $versions = $files->paginate(20);
        foreach ($versions as $file) {
            $file->setRelation('agenda', $agenda);
        }

        $sourceLink = null;
        $source = $agenda->source_submission_id ? Submission::find($agenda->source_submission_id) : null;
        if ($source?->letterDetail && Gate::allows('view', $source)) {
            $sourceLink = ['url' => route('correspondence.show', $source->letterDetail), 'tracking_code' => $source->tracking_code];
        }

        return view('agendas.show', ['agenda' => $agenda, 'files' => $versions, 'sourceLink' => $sourceLink]);
    }

    public function store(SaveAgendaRequest $request, SaveAgendaAction $action): RedirectResponse
    {
        $agenda = $action->execute(null, $this->actor($request), $request->validated());

        return to_route('agendas.show', $agenda)->with('status', 'Agenda tersimpan.');
    }

    public function update(SaveAgendaRequest $request, Agenda $agenda, SaveAgendaAction $action): RedirectResponse
    {
        $action->execute($agenda, $this->actor($request), $request->validated());

        return to_route('agendas.show', $agenda)->with('status', 'Agenda diperbarui.');
    }

    public function replace(StoreAgendaAttachmentRequest $request, Agenda $agenda, SaveAgendaAction $action): RedirectResponse
    {
        $action->execute($agenda, $this->actor($request), $request->validated());

        return to_route('agendas.show', $agenda)->with('status', 'Versi lampiran tersimpan secara privat. Versi sebelumnya dipertahankan.');
    }

    public function publish(PublishAgendaAttachmentRequest $request, Agenda $agenda, PublishAgendaAttachmentAction $action): RedirectResponse
    {
        $action->execute($agenda, $this->actor($request), (int) $request->validated('current_file_id'), $request->boolean('attachment_is_public'));

        return to_route('agendas.show', $agenda)->with('status', 'Akses publik lampiran diperbarui.');
    }

    public function destroy(Request $request, Agenda $agenda, DeleteAgendaAction $action): RedirectResponse
    {
        $action->execute($agenda, $this->actor($request));

        return to_route('agendas.index')->with('status', 'Agenda nonaktif tanpa lampiran dihapus.');
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}
