<?php

namespace App\Services\Submissions;

use App\Models\Submission;
use App\Models\SubmissionFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mime\MimeTypes;

class SubmissionPdf
{
    public function path(Submission $submission, SubmissionFile $file): string
    {
        abort_unless($file->submission_id === $submission->id && $file->mime_type === 'application/pdf', 404);
        $prefix = 'submissions/'.$submission->id.'/'.$file->getAttribute('document_category').'/';
        $relative = $file->file_path;
        abort_unless(preg_match('/^[A-Z0-9_-]+$/D', (string) $file->getAttribute('document_category')) && str_starts_with($relative, $prefix)
            && preg_match('/^[A-Za-z0-9]{40}\.pdf$/D', substr($relative, strlen($prefix))), 404);
        $disk = Storage::disk('submissions');
        $root = realpath($disk->path(''));
        $path = realpath($disk->path($relative));
        abort_unless($root && $path && is_file($path) && str_starts_with(str_replace('\\', '/', $path), rtrim(str_replace('\\', '/', $root), '/').'/'), 404);
        abort_unless(filesize($path) > 0 && filesize($path) <= 20 * 1024 * 1024 && MimeTypes::getDefault()->guessMimeType($path) === 'application/pdf', 404);
        $handle = fopen($path, 'rb');
        $signature = $handle ? fread($handle, 5) : false;
        if ($handle) {
            fclose($handle);
        }
        abort_unless($signature === '%PDF-', 404);

        return $path;
    }
}
