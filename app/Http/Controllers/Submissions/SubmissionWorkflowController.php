<?php

namespace App\Http\Controllers\Submissions;

use App\Actions\Submissions\ApproveSubmissionStepAction;
use App\Actions\Submissions\RejectSubmissionAction;
use App\Actions\Submissions\RequestSubmissionRevisionAction;
use App\Actions\Submissions\VerifySubmissionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submissions\ReviewSubmissionRequest;
use App\Http\Requests\Submissions\VerifySubmissionRequest;
use App\Http\Requests\Submissions\WorkflowQueueRequest;
use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\SubmissionAccessQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class SubmissionWorkflowController extends Controller
{
    public function index(WorkflowQueueRequest $request, SubmissionAccessQuery $access): View
    {
        Gate::authorize('reviewAny', Submission::class);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $filters = $request->validated();
        $query = ($filters['scope'] ?? '') === 'all'
            ? $access->visibleTo($actor)->whereNotIn('status', ['DRAFT'])->where('form_profile', '!=', 'CORRESPONDENCE')
            : $access->workflowQueue($actor);
        $counts = (clone $query)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['q'])) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->where(fn ($query) => $query->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("tracking_code LIKE ? ESCAPE '!'", [$pattern]));
        }
        $submissions = $query->with(['serviceType', 'division', 'currentWorkflowStep', 'user:id,name'])
            ->orderByRaw("CASE status WHEN 'SUBMITTED' THEN 0 WHEN 'REVISED' THEN 1 ELSE 2 END")
            ->orderBy('submitted_at')
            ->paginate(20)->withQueryString();

        return view('submissions.workflow-queue', compact('submissions', 'filters', 'counts'));
    }

    public function verify(VerifySubmissionRequest $request, Submission $submission, VerifySubmissionAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($submission, $actor, $request->validated('notes'), $request->validated('proposal_route'));

        return to_route('workflow.queue')->with('status', 'Verifikasi administrasi berhasil dicatat.');
    }

    public function decide(ReviewSubmissionRequest $request, Submission $submission, ApproveSubmissionStepAction $approve, RequestSubmissionRevisionAction $revise, RejectSubmissionAction $reject): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $data = $request->validated();
        match ($data['decision']) {
            'approved' => $approve->execute($submission, $actor, $data['notes'] ?? null),
            'revision_requested' => $revise->execute($submission, $actor, $data['notes'], array_values(array_map('intval', $data['revision_requirements']))),
            'rejected' => $reject->execute($submission, $actor, $data['notes']),
            default => abort(422, 'Keputusan tidak didukung.'),
        };

        return to_route('workflow.queue')->with('status', 'Keputusan tahap berhasil dicatat.');
    }
}
