<?php

namespace App\Http\Controllers\Submissions;

use App\Actions\Submissions\ConfirmProposalActivityAction;
use App\Actions\Submissions\UploadProposalLpjAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submissions\ProposalActivityRequest;
use App\Http\Requests\Submissions\ProposalMonitorRequest;
use App\Http\Requests\Submissions\UploadProposalLpjRequest;
use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\ProposalMonitoringQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

class ProposalLpjController extends Controller
{
    public function index(ProposalMonitorRequest $request, ProposalMonitoringQuery $query): View
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $base = $query->visibleTo($actor);
        $counts = [];
        foreach (['approved', 'confirmation', 'verification', 'upload', 'due_soon', 'late', 'review', 'complete'] as $stage) {
            $counts[$stage] = $query->filter(clone $base, $stage)->count();
        }
        $rows = $query->filter(clone $base, (string) $request->input('stage'));
        if ($request->filled('q')) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $request->string('q')->toString()).'%';
            $rows->whereHas('proposal', fn ($root) => $root->where(fn ($text) => $text->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("tracking_code LIKE ? ESCAPE '!'", [$pattern])));
        }

        return view('submissions.proposals.index', ['rows' => $rows->with(['proposal.serviceType', 'proposal.user:id,name', 'lpj'])->latest('id')->paginate(20)->withQueryString(), 'counts' => $counts, 'filters' => $request->validated()]);
    }

    public function activity(ProposalActivityRequest $request, Submission $submission, ConfirmProposalActivityAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($submission, $actor, $request->string('operation')->toString(), $request->validated());

        return to_route('submissions.show', $submission)->with('status', 'Konfirmasi kegiatan diperbarui.');
    }

    public function upload(UploadProposalLpjRequest $request, Submission $submission, UploadProposalLpjAction $action): RedirectResponse
    {
        $actor = $request->user();
        $file = $request->file('file');
        abort_unless($actor instanceof User && $file instanceof UploadedFile, 403);
        $lpj = $action->execute($submission, $actor, $file);

        return to_route('submissions.show', $submission)->with('status', 'LPJ telah dikirim melalui workflow layanan LPJ.')->with('whatsapp_submission_id', $lpj->id);
    }
}
