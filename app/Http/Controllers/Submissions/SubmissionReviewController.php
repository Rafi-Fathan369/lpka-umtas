<?php

namespace App\Http\Controllers\Submissions;

use App\Actions\Submissions\SavePdfReviewAction;
use App\Actions\Submissions\SavePdfReviewDraftAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submissions\SavePdfReviewDraftRequest;
use App\Http\Requests\Submissions\SavePdfReviewRequest;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionReviewDraft;
use App\Models\User;
use App\Services\Submissions\ProposalV5;
use App\Services\Submissions\SubmissionPdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SubmissionReviewController extends Controller
{
    public function show(Request $request, Submission $submission, SubmissionFile $file): View
    {
        Gate::authorize('view', $submission);
        abort_unless($submission->getAttribute('proposal_v5') && $file->submission_id === $submission->id, 404);
        $path = app(SubmissionPdf::class)->path($submission, $file);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $request->validate(['review_page' => ['nullable', 'integer', 'between:1,100000']]);
        $internal = app(ProposalV5::class)->administrator($actor) || app(ProposalV5::class)->head($actor, $submission);
        $reviews = $submission->reviews()->where('submission_file_id', $file->id)
            ->when(! $internal, fn ($q) => $q->where('visibility', 'APPLICANT'))->with(['annotations', 'reviewer:id,name'])->latest('id')->paginate(10, ['*'], 'review_page');
        $digest = hash_file('sha256', $path);
        $annotations = [];
        foreach ($reviews as $review) {
            abort_unless(hash_equals((string) $review->getAttribute('file_sha256'), (string) $digest), 409, 'Isi dokumen berubah. Hubungi Admin; review tidak dipindahkan ke dokumen lain.');
            foreach ($review->annotations as $annotation) {
                $annotations[] = ['id' => $annotation->id, 'page' => $annotation->getAttribute('page'), 'tool' => $annotation->getAttribute('tool'),
                    'geometry' => $annotation->getAttribute('geometry'), 'comment' => $annotation->getAttribute('comment'), 'author' => $review->reviewer->name ?? 'Pemeriksa'];
            }
        }
        $canReview = app(ProposalV5::class)->head($actor, $submission) && Gate::allows('actOnCurrentStep', $submission) && $file->is_current;
        $draft = $canReview ? SubmissionReviewDraft::where('submission_file_id', $file->id)->where('reviewer_id', $actor->id)->where('review_epoch', $submission->getAttribute('review_epoch'))->whereNull('submitted_at')->first() : null;
        abort_if($draft && ! hash_equals((string) $draft->getAttribute('file_sha256'), (string) $digest), 409, 'Isi PDF berubah sejak draft disimpan.');

        return view('submissions.review', compact('submission', 'file', 'annotations', 'canReview', 'reviews', 'internal', 'digest', 'draft'));
    }

    public function draft(SavePdfReviewDraftRequest $request, Submission $submission, SubmissionFile $file, SavePdfReviewDraftAction $action): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $draft = $action->execute($actor, $submission, $file, $request->validated());

        return response()->json(['revision' => $draft->getAttribute('revision'), 'message' => 'Draft review tersimpan. Keputusan belum dikirim.']);
    }

    public function source(Submission $submission, SubmissionFile $file): BinaryFileResponse
    {
        Gate::authorize('view', $submission);
        abort_unless($submission->getAttribute('proposal_v5'), 404);
        $path = app(SubmissionPdf::class)->path($submission, $file);

        return response()->file($path, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Disposition' => 'inline; filename="document.pdf"'])->setPrivate();
    }

    public function store(SavePdfReviewRequest $request, Submission $submission, SubmissionFile $file, SavePdfReviewAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($actor, $submission, $file, $request->validated());

        return to_route('submissions.show', $submission)->with('status', 'Review tersimpan. Tindak lanjut Admin dibuat otomatis; WhatsApp tetap dikirim manual.');
    }
}
