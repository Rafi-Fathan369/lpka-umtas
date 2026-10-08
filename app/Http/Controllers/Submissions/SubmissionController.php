<?php

namespace App\Http\Controllers\Submissions;

use App\Actions\Submissions\CreateSubmissionAction;
use App\Actions\Submissions\SubmitSubmissionAction;
use App\Actions\Submissions\UploadSubmissionFileAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submissions\StoreSubmissionCommentRequest;
use App\Http\Requests\Submissions\StoreSubmissionRequest;
use App\Http\Requests\Submissions\UploadSubmissionFileRequest;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\SubmissionApproval;
use App\Models\SubmissionComment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class SubmissionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Submission::class);

        return view('submissions.index', ['submissions' => Submission::with('serviceType')->where('user_id', $request->user()?->id)->latest()->paginate(20)]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Submission::class);
        $services = ServiceType::available()->internal()->orderBy('name')->get();
        $service = $services->firstWhere('id', $request->integer('service_type_id'));
        abort_if($request->filled('service_type_id') && ! $service, 404);

        return view('submissions.create', compact('services', 'service') + ['guest' => false]);
    }

    public function store(StoreSubmissionRequest $request, CreateSubmissionAction $action): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $submission = $action->execute(ServiceType::findOrFail($request->integer('service_type_id')), $request->validated(), $request->uploads(), $user, $request->input('intent') === 'submit');

        return to_route('submissions.show', $submission)->with('status', 'Pengajuan berhasil disimpan.');
    }

    public function show(Request $request, Submission $submission): View
    {
        Gate::authorize('view', $submission);
        $submission->load(['serviceType.requirements', 'files', 'histories']);
        $comments = $submission->comments();
        if (! Gate::allows('internal', [SubmissionComment::class, $submission])) {
            $comments->where('visibility', 'APPLICANT');
        }
        $revisionApproval = $submission->status === 'REVISION_REQUIRED'
            ? $submission->approvals()->where('decision', 'revision_requested')->with('revisionRequirements.serviceRequirement')->latest('id')->first()
            : null;
        $approvals = Gate::allows('viewAny', [SubmissionApproval::class, $submission])
            ? $submission->approvals()->with(['workflowStep', 'approver'])->get()
            : collect();

        return view('submissions.show', ['submission' => $submission, 'comments' => $comments->get(), 'revisionApproval' => $revisionApproval, 'approvals' => $approvals]);
    }

    public function history(Submission $submission): View
    {
        Gate::authorize('view', $submission);

        return view('submissions.history', ['submission' => $submission]);
    }

    public function submit(Request $request, Submission $submission, SubmitSubmissionAction $action): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $action->execute($submission, $user);

        return to_route('submissions.show', $submission)->with('status', 'Pengajuan telah dikirim.');
    }

    public function upload(UploadSubmissionFileRequest $request, Submission $submission, UploadSubmissionFileAction $action): RedirectResponse
    {
        $user = $request->user();
        $file = $request->file('file');
        abort_unless($user instanceof User && $file instanceof UploadedFile, 403);
        $action->execute($submission, $request->integer('service_requirement_id'), $file, $user);

        return to_route('submissions.show', $submission)->with('status', 'Versi dokumen berhasil disimpan.');
    }

    public function comment(StoreSubmissionCommentRequest $request, Submission $submission): RedirectResponse
    {
        $submission->comments()->create($request->validated() + ['user_id' => $request->user()?->id]);

        return to_route('submissions.show', $submission)->with('status', 'Catatan berhasil ditambahkan.');
    }
}
