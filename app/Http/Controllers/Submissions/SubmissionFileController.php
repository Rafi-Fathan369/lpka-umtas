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
        abort_unless(Storage::disk('submissions')->exists($file->file_path), 404);

        return Storage::disk('submissions')->download($file->file_path, $file->original_name, [
            'Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
