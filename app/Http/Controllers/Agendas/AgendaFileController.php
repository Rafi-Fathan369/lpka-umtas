<?php

namespace App\Http\Controllers\Agendas;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\AgendaFileVersion;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgendaFileController extends Controller
{
    public function download(AgendaFileVersion $file): StreamedResponse
    {
        Gate::authorize('download', $file);

        return $this->stream($file);
    }

    public function publicDownload(int $agenda): StreamedResponse
    {
        $record = Agenda::published()->where('attachment_is_public', true)->findOrFail($agenda);
        $file = $record->currentFile;
        abort_unless($file instanceof AgendaFileVersion, 404);
        $file->setRelation('agenda', $record);
        abort_unless(Gate::allows('publicDownload', $file), 404);

        return $this->stream($file);
    }

    private function stream(AgendaFileVersion $file): StreamedResponse
    {
        abort_unless(preg_match('#^agendas/[0-9]+/[a-f0-9]{40}\.pdf$#D', $file->file_path) === 1 && str_starts_with($file->file_path, 'agendas/'.$file->agenda_id.'/') && Storage::disk('agenda_attachments')->exists($file->file_path), 404);

        return Storage::disk('agenda_attachments')->download($file->file_path, $file->original_name, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow']);
    }
}
