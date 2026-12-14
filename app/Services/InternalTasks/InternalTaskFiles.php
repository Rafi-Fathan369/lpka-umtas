<?php

namespace App\Services\InternalTasks;

use App\Models\InternalTask;
use App\Models\InternalTaskFileVersion;
use App\Models\User;
use App\Services\Agendas\AgendaAttachmentValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class InternalTaskFiles
{
    /** @param list<string> $writtenPaths */
    public function store(InternalTask $task, User $actor, UploadedFile $upload, string $kind, array &$writtenPaths): InternalTaskFileVersion
    {
        if (! in_array($kind, ['INSTRUCTION', 'DRAFT', 'HANDOVER'], true)) {
            throw new RuntimeException('Kategori dokumen tidak tersedia.');
        }
        app(AgendaAttachmentValidator::class)->validate($upload);
        $sha = hash_file('sha256', $upload->getPathname());
        if ($sha === false) {
            throw new RuntimeException('Berkas tidak dapat diverifikasi.');
        }
        $path = Storage::disk('submissions')->putFileAs('internal-tasks/'.$task->id, $upload, bin2hex(random_bytes(20)).'.pdf', ['visibility' => 'private']);
        if ($path === false) {
            throw new RuntimeException('Penyimpanan dokumen tugas gagal.');
        }
        $writtenPaths[] = $path;
        $version = (int) $task->files()->where('kind', $kind)->max('version') + 1;
        $task->files()->where('kind', $kind)->where('is_current', true)->update(['is_current' => false]);
        $file = $task->files()->make(['kind' => $kind, 'original_name' => preg_replace('/[\x00-\x1F\x7F]/', '', basename(str_replace('\\', '/', $upload->getClientOriginalName()))),
            'stored_name' => basename($path), 'file_path' => $path, 'mime_type' => 'application/pdf', 'file_size' => $upload->getSize(), 'sha256' => $sha, 'version' => $version, 'is_current' => true]);
        $file->uploader()->associate($actor);
        $file->save();

        return $file;
    }

    public function verify(InternalTaskFileVersion $file): void
    {
        if (! preg_match('#^internal-tasks/'.$file->internal_task_id.'/[a-f0-9]{40}\.pdf$#D', $file->file_path) || ! Storage::disk('submissions')->exists($file->file_path)) {
            throw ValidationException::withMessages(['file' => 'Dokumen tugas tidak tersedia.']);
        }
        $stream = Storage::disk('submissions')->readStream($file->file_path);
        if (! is_resource($stream)) {
            throw ValidationException::withMessages(['file' => 'Dokumen tugas tidak tersedia.']);
        }
        try {
            $hash = hash_init('sha256');
            $size = hash_update_stream($hash, $stream);
            if ($size !== $file->file_size || ! hash_equals($file->sha256, hash_final($hash))) {
                throw ValidationException::withMessages(['file' => 'Integritas dokumen tugas tidak sesuai.']);
            }
        } finally {
            fclose($stream);
        }
    }
}
