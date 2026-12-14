<?php

namespace App\Http\Controllers\Correspondence;

use App\Actions\Correspondence\CreateLetterAgendaAction;
use App\Actions\Correspondence\DisposeLetterAction;
use App\Actions\Correspondence\UpdateLetterAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Correspondence\LetterAgendaRequest;
use App\Http\Requests\Correspondence\LetterIndexRequest;
use App\Http\Requests\Correspondence\UpdateLetterRequest;
use App\Models\Agenda;
use App\Models\Division;
use App\Models\LetterDetail;
use App\Models\ServiceType;
use App\Models\User;
use App\Services\Correspondence\LetterAccess;
use App\Services\Correspondence\LetterInboxQuery;
use App\Services\Correspondence\LetterRequestQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LetterController extends Controller
{
    public function index(LetterIndexRequest $request, LetterInboxQuery $query, LetterRequestQuery $requests): View
    {
        $filters = $request->validated();
        $tab = $filters['tab'] ?? 'requests';
        $configuredServices = Gate::allows('viewAny', ServiceType::class)
            ? ServiceType::where('collect_letter_type', true)->with('workflowSteps')->orderBy('name')->limit(6)->get()
            : collect();

        return view('correspondence.index', ['submissions' => ($tab === 'incoming' ? $query : $requests)->execute($this->actor($request), $filters),
            'filters' => $filters, 'tab' => $tab, 'configuredServices' => $configuredServices]);
    }

    public function show(Request $request, LetterDetail $letter): View
    {
        Gate::authorize('view', $letter);
        $root = $letter->submission;
        $root->load('files');
        $manage = Gate::allows('manage', $letter);
        $dispositions = $letter->dispositions()->with(['recipient:id,name', 'division:id,name']);
        if (! $manage) {
            $dispositions->where('is_active', true)->where('recipient_id', $this->actor($request)->id);
        }
        $recipients = $manage ? User::role(['kepala_bagian', 'kepala_lpka'])->where('is_active', true)->whereNotNull('email_verified_at')->with(['roles', 'permissions', 'division'])->get()->filter(fn (User $u) => app(LetterAccess::class)->inbox($u)) : collect();

        return view('correspondence.show', ['letter' => $letter, 'submission' => $root, 'dispositions' => $dispositions->paginate(20, ['*'], 'disposition_page'), 'histories' => $root->histories()->reorder()->latest('id')->paginate(20, ['id', 'submission_id', 'action', 'from_status', 'to_status', 'created_at'], 'history_page'), 'comments' => $manage ? $root->comments()->latest()->paginate(20, ['*'], 'comment_page') : null, 'recipients' => $recipients]);
    }

    public function update(UpdateLetterRequest $request, LetterDetail $letter, string $operation, UpdateLetterAction $action, DisposeLetterAction $dispose): RedirectResponse
    {
        if ($operation === 'dispose') {
            $dispose->execute($letter, $this->actor($request), $request->validated());
        } else {
            $action->execute($letter, $this->actor($request), $operation, $request->validated());
        }

        return to_route('correspondence.show', $letter)->with('status', 'Tindakan persuratan tersimpan.');
    }

    public function agenda(LetterDetail $letter): View|RedirectResponse
    {
        Gate::authorize('convert', $letter);
        $existing = Agenda::where('source_submission_id', $letter->submission_id)->first();
        if ($existing) {
            Gate::authorize('view', $existing);

            return to_route('agendas.show', $existing);
        }

        return view('agendas.form', ['agenda' => new Agenda, 'letterSource' => $letter, 'divisions' => Division::active()->orderBy('name')->get(['id', 'name'])]);
    }

    public function storeAgenda(LetterAgendaRequest $request, LetterDetail $letter, CreateLetterAgendaAction $action): RedirectResponse
    {
        return to_route('agendas.show', $action->execute($letter, $this->actor($request), $request->validated()))->with('status', 'Agenda tersimpan setelah tinjauan.');
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}
