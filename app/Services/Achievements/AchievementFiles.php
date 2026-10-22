<?php

namespace App\Services\Achievements;

use App\Models\Achievement;
use App\Models\AchievementFile;
use App\Models\User;
use App\Services\Reporting\ReportFileValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AchievementFiles
{
    public function validate(UploadedFile $file, bool $photo): void
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext === 'pdf' && ! $photo) {
            app(ReportFileValidator::class)->validate($file);

            return;
        }
        $image = @getimagesize($file->getPathname());
        $mime = app(ReportFileValidator::class)->mime($file);
        if (! $file->isValid() || $file->getSize() <= 0 || $file->getSize() > 20 * 1024 * 1024 || mb_strlen($file->getClientOriginalName()) > 255
            || ! in_array($ext, ['jpg', 'jpeg', 'png'], true) || ! is_array($image) || $image['mime'] !== $mime
            || $mime !== ($ext === 'png' ? 'image/png' : 'image/jpeg') || $image[0] > 16000 || $image[1] > 16000) {
            throw ValidationException::withMessages(['evidence' => 'Gunakan PDF, JPG, atau PNG yang valid, maksimal 20 MB; foto memakai JPG/PNG.']);
        }
    }

    /** @param list<string> $written */
    public function store(Achievement $achievement, User $actor, UploadedFile $upload, string $slot, array &$written): void
    {
        $path = 'achievements/'.$achievement->id.'/'.bin2hex(random_bytes(20)).'.'.strtolower($upload->getClientOriginalExtension());
        $written[] = $path;
        $stream = fopen($upload->getPathname(), 'rb');
        if ($stream === false) {
            throw new \RuntimeException('Bukti tidak dapat dibaca.');
        }
        try {
            if (! Storage::disk('submissions')->put($path, $stream)) {
                throw new \RuntimeException('Bukti tidak dapat disimpan.');
            }
        } finally {
            fclose($stream);
        }
        $version = (int) $achievement->files()->where('slot', $slot)->max('version') + 1;
        $achievement->files()->where('slot', $slot)->where('is_current', true)->update(['is_current' => false]);
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', basename(str_replace('\\', '/', $upload->getClientOriginalName()))) ?: 'bukti';
        $achievement->files()->create(['uploaded_by' => $actor->id, 'slot' => $slot, 'version' => $version, 'is_current' => true, 'original_name' => $name, 'file_path' => $path, 'mime_type' => app(ReportFileValidator::class)->mime($upload), 'file_size' => $upload->getSize(), 'sha256' => hash_file('sha256', $upload->getPathname())]);
    }

    public function verify(AchievementFile $file): void
    {
        $disk = Storage::disk('submissions');
        $valid = preg_match('~^achievements/'.preg_quote((string) $file->achievement_id, '~').'/[a-f0-9]{40}\.(pdf|png|jpe?g)$~D', $file->file_path)
            && $disk->exists($file->file_path) && $disk->size($file->file_path) === $file->file_size;
        if (! $valid) {
            abort(404);
        }
        $stream = $disk->readStream($file->file_path);
        if (! is_resource($stream)) {
            abort(404);
        }
        try {
            $hash = hash_init('sha256');
            hash_update_stream($hash, $stream);
            $valid = hash_equals($file->sha256, hash_final($hash));
        } finally {
            fclose($stream);
        }
        abort_unless($valid, 404);
    }
}
