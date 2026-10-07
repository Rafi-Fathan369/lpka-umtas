<?php

namespace App\Http\Controllers\Submissions;

use App\Actions\Submissions\ApproveSubmissionStepAction;
use App\Actions\Submissions\RejectSubmissionAction;
use App\Actions\Submissions\RequestSubmissionRevisionAction;
use App\Actions\Submissions\VerifySubmissionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submissions\ReviewSubmissionRequest;
use App\Http\Requests\Submissions\VerifySubmissionRequest;
use App\Models\Submission;
use App\Models\User;
use App\Policies\SubmissionPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SubmissionWorkflowController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('reviewAny', Submission::class);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $roleKeys = app(SubmissionPolicy::class)->reviewableRoleKeys($actor);
        $submissions = Submission::with(['serviceType', 'division', 'currentWorkflowStep'])
            ->whereIn('status', ['SUBMITTED', 'IN_REVIEW', 'REVISED'])
            ->where(function ($query) use ($roleKeys, $actor): void {
                foreach ($roleKeys as $roleKey) {
                    $query->orWhere(function ($candidate) use ($roleKey, $actor): void {
                        $candidate->whereHas('currentWorkflowStep', fn ($step) => $step->where('role_key', $roleKey));
                        if ($roleKey === 'kepala_bagian') {
                            $candidate->where('division_id', $actor->division_id);
                        }
                        if (in_array($roleKey, ['super_admin', 'kepala_lpka'], true)) {
                            $candidate->where('is_confidential', false);
                            $candidate->whereHas('serviceType', fn ($service) => $service->where('is_confidential', false));
                        }
                    });
                }
            })
            ->orderByRaw("CASE status WHEN 'SUBMITTED' THEN 0 WHEN 'REVISED' THEN 1 ELSE 2 END")
            ->orderBy('submitted_at')
            ->paginate(20);

        return view('submissions.workflow-queue', compact('submissions'));
    }

    public function verify(VerifySubmissionRequest $request, Submission $submission, VerifySubmissionAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($submission, $actor, $request->validated('notes'));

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
