<?php

namespace App\Http\Controllers\Submissions;

use App\Actions\Submissions\EndorseDocumentAction;
use App\Actions\Submissions\SaveDocumentReviewAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submissions\EndorseDocumentRequest;
use App\Http\Requests\Submissions\SaveDocumentReviewRequest;
use App\Models\Submission;
use App\Models\SubmissionDocumentEndorsement;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Services\Submissions\DocumentEndorsement;
use App\Services\Submissions\DocumentReviewPage;
use App\Services\Submissions\SubmissionPdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentReviewController extends Controller
{
    public function show(Request $request, Submission $submission, SubmissionFile $file): View
    {
        return view('submissions.document-review', app(DocumentReviewPage::class)->data($request, $submission, $file));
    }

    public function source(Request $request, Submission $submission, SubmissionFile $file): BinaryFileResponse
    {
        Gate::authorize('view', $submission);
        abort_if($submission->isLetter(), 404);

        $path = app(SubmissionPdf::class)->path($submission, $file);
        $request->validate(['salinan' => ['nullable', 'integer', 'min:1']]);
        if ($request->filled('salinan')) {
            $copy = $submission->endorsements()->where('submission_file_id', $file->id)->findOrFail($request->integer('salinan'));
            abort_unless(hash_equals((string) $copy->getAttribute('source_sha256'), (string) hash_file('sha256', $path)), 409);
            $path = app(DocumentEndorsement::class)->path($copy);
        }

        return response()->file($path, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => 'sandbox', 'Content-Disposition' => 'inline; filename="document.pdf"']);
    }

    public function store(SaveDocumentReviewRequest $request, Submission $submission, SubmissionFile $file, SaveDocumentReviewAction $action): RedirectResponse|JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        try {
            $action->execute($actor, $submission, $file, $request->validated());
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('submissions.document-review', [$submission, $file]));
        }
        $canSign = app(DocumentEndorsement::class)->approval($actor, $submission->fresh(), $file) !== null;
        $redirect = $canSign ? route('submissions.show', [$submission, 'document_file' => $file->id]).'#document-signature' : route('submissions.show', $submission);
        $message = $canSign ? 'Persetujuan tahap Anda tersimpan. Anda dapat memasang tanda tangan dan stempel.' : 'Keputusan dan koreksi tersimpan.';
        $request->session()->flash('status', $message);

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'redirect' => $redirect])
            : redirect($redirect)->with('status', $message);
    }

    public function endorse(EndorseDocumentRequest $request, Submission $submission, SubmissionFile $file, EndorseDocumentAction $action): RedirectResponse|JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        try {
            $action->execute($actor, $submission, $file, $request->validated());
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('submissions.document-review', [$submission, $file]));
        }

        if ($request->expectsJson()) {
            $request->session()->flash('status', 'Salinan bertanda tangan tersimpan. PDF asli tetap tersedia.');

            return response()->json(['message' => 'Salinan bertanda tangan tersimpan.', 'redirect' => route('submissions.show', $submission)]);
        }

        return to_route('submissions.show', $submission)->with('status', 'Salinan bertanda tangan tersimpan. PDF asli tetap tersedia.');
    }

    public function download(SubmissionDocumentEndorsement $endorsement): StreamedResponse
    {
        Gate::authorize('view', $endorsement->submission);
        $path = (string) $endorsement->getAttribute('file_path');
        abort_unless(preg_match('~^endorsements/'.$endorsement->getAttribute('submission_id').'/[a-f0-9]{40}\.pdf$~D', $path) === 1, 404);
        $disk = Storage::disk('submissions');
        abort_unless($disk->exists($path) && hash_equals((string) $endorsement->getAttribute('file_sha256'), (string) hash_file('sha256', $disk->path($path))), 409, 'Integritas salinan PDF tidak sesuai.');

        return $disk->download($path, 'Dokumen-LPKA.pdf', ['Content-Type' => 'application/octet-stream', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
