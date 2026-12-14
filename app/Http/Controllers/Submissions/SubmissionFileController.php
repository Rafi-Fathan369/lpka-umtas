<?php

namespace App\Http\Controllers\Submissions;

use App\Http\Controllers\Controller;
use App\Models\SubmissionFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionFileController extends Controller
{
    public function download(SubmissionFile $file): StreamedResponse
    {
        Gate::authorize('download', $file);
        if ($file->submission->isLetter()) {
            $prefix = 'submissions/'.$file->submission_id.'/'.$file->document_category.'/';
            abort_unless(preg_match('/^[A-Z0-9_-]+$/D', $file->document_category) && str_starts_with($file->file_path, $prefix)
                && preg_match('/^[A-Za-z0-9]{40}\.pdf$/D', substr($file->file_path, strlen($prefix))), 404);
        }
        abort_unless(Storage::disk('submissions')->exists($file->file_path), 404);

        return Storage::disk('submissions')->download($file->file_path, $file->original_name, [
            'Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
