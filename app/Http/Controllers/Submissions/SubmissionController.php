<?php

namespace App\Http\Controllers\Submissions;

use App\Actions\Submissions\CreateSubmissionAction;
use App\Actions\Submissions\SaveDraftSubmissionMetadataAction;
use App\Actions\Submissions\SubmitSubmissionAction;
use App\Actions\Submissions\UploadSubmissionFileAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submissions\SaveDraftSubmissionMetadataRequest;
use App\Http\Requests\Submissions\StoreSubmissionCommentRequest;
use App\Http\Requests\Submissions\StoreSubmissionRequest;
use App\Http\Requests\Submissions\UploadSubmissionFileRequest;
use App\Models\Ormawa;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\SubmissionApproval;
use App\Models\SubmissionComment;
use App\Models\User;
use App\Services\Users\AccountProfile;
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

    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', Submission::class);
        $services = ServiceType::available()->internal()->where('form_profile', '!=', 'CORRESPONDENCE')->whereNotIn('id', ServiceType::whereNotNull('lpj_service_type_id')->select('lpj_service_type_id'))->orderBy('name')->get();
        $service = $services->firstWhere('id', $request->integer('service_type_id'));
        abort_if($request->filled('service_type_id') && ! $service, 404);
        if ($service && ! $service->getAttribute('proposal_v5_enabled') && $service->requires_complete_profile && $request->user()?->hasRole('mahasiswa') && app(AccountProfile::class)->missing($request->user()) !== []) {
            return to_route('profile.edit')->with('status', 'Lengkapi profil mahasiswa sebelum mengajukan layanan ini.');
        }

        return view('submissions.create', compact('services', 'service') + ['guest' => false, 'ormawas' => Ormawa::active()->ordered()->get(['id', 'name', 'category'])]);
    }

    public function store(StoreSubmissionRequest $request, CreateSubmissionAction $action): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $submission = $action->execute(ServiceType::findOrFail($request->integer('service_type_id')), $request->validated(), $request->uploads(), $user, $request->input('intent') === 'submit');

        return to_route('submissions.show', $submission)->with('status', 'Pengajuan berhasil disimpan.');
    }

    public function show(Request $request, Submission $submission): View|RedirectResponse
    {
        Gate::authorize('view', $submission);
        if ($submission->isLetter()) {
            return to_route('correspondence.show', $submission->letterDetail);
        }
        $submission->load(['serviceType.requirements', 'serviceType.workflowSteps', 'currentWorkflowStep', 'user:id,name,phone', 'division', 'files', 'histories', 'ormawa']);
        $submission->load(['proposalFollowUp.lpj.serviceType.requirements', 'proposalFollowUp.lpj.serviceType.workflowSteps', 'proposalFollowUp.lpj.files', 'proposalFollowUp.lpj.currentWorkflowStep', 'parentProposalLink.proposal']);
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

        $outputQuery = $submission->outputFiles();
        $linkedLpj = $submission->proposalFollowUp?->lpj;
        $linkedRevision = $linkedLpj && Gate::allows('uploadRevision', $linkedLpj) ? $linkedLpj->approvals()->where('decision', 'revision_requested')->with('revisionRequirements.serviceRequirement')->latest('id')->first() : null;
        $linkedApplicantComments = $linkedLpj && Gate::allows('view', $linkedLpj) ? $linkedLpj->comments()->where('visibility', 'APPLICANT')->get() : collect();
        if ($request->user()?->hasRole('mahasiswa')) {
            $outputQuery->where('is_current', true)->where('is_released', true);
        }
        $outputs = $outputQuery->paginate(20, ['*'], 'output_page')->withQueryString();
        $outputs->setCollection($outputs->getCollection()->each(fn ($output) => $output->setRelation('submission', $submission))->filter(fn ($output) => Gate::allows('download', $output)));

        return view($submission->getAttribute('proposal_v5') ? 'submissions.v5-show' : 'submissions.show', ['submission' => $submission, 'comments' => $comments->get(), 'revisionApproval' => $revisionApproval, 'approvals' => $approvals,
            'linkedRevision' => $linkedRevision, 'linkedApplicantComments' => $linkedApplicantComments, 'outputs' => $outputs, 'ormawas' => Gate::allows('update', $submission) ? Ormawa::active()->ordered()->get(['id', 'name', 'category']) : collect()]);
    }

    public function metadata(SaveDraftSubmissionMetadataRequest $request, Submission $submission, SaveDraftSubmissionMetadataAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($submission, $actor, $request->validated());

        return to_route('submissions.show', $submission)->with('status', 'Data draf diperbarui.');
    }

    public function history(Submission $submission): View|RedirectResponse
    {
        Gate::authorize('view', $submission);

        if ($submission->isLetter()) {
            return to_route('correspondence.show', $submission->letterDetail);
        }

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
