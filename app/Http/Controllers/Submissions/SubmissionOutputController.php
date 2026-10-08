<?php

namespace App\Http\Controllers\Submissions;

use App\Actions\Submissions\ReleaseSubmissionOutputAction;
use App\Actions\Submissions\UploadSubmissionOutputAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submissions\ReleaseSubmissionOutputRequest;
use App\Http\Requests\Submissions\UploadSubmissionOutputRequest;
use App\Models\Submission;
use App\Models\SubmissionOutputFile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionOutputController extends Controller
{
    public function store(UploadSubmissionOutputRequest $request, Submission $submission, UploadSubmissionOutputAction $action): RedirectResponse
    {
        $actor = $request->user();
        $upload = $request->file('file');
        abort_unless($actor instanceof User && $upload instanceof UploadedFile, 403);
        $action->execute($submission, $actor, $upload, $request->validated());

        return to_route('submissions.show', $submission)->with('status', 'Dokumen terbit berhasil disimpan.');
    }

    public function release(ReleaseSubmissionOutputRequest $request, SubmissionOutputFile $output, ReleaseSubmissionOutputAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($output, $actor, $request->boolean('is_released'));

        return to_route('submissions.show', $output->submission_id)->with('status', 'Ketersediaan dokumen untuk pemohon diperbarui.');
    }

    public function download(SubmissionOutputFile $output): StreamedResponse
    {
        Gate::authorize('download', $output);
        abort_unless(preg_match('/^outputs\/'.$output->submission_id.'\/[a-f0-9]{40}\.pdf$/D', $output->file_path) && Storage::disk('submissions')->exists($output->file_path), 404);

        return Storage::disk('submissions')->download($output->file_path, $output->original_name, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
