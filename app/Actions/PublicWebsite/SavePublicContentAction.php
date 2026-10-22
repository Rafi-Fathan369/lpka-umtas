<?php

namespace App\Actions\PublicWebsite;

use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\PublicWebsite\PublicContentRegistry;
use App\Services\PublicWebsite\PublicMedia;
use App\Services\PublicWebsite\PublicUploadValidator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class SavePublicContentAction
{
    public function __construct(private PublicUploadValidator $validator) {}

    /** @param array<string, mixed> $data */
    public function execute(string $section, Model $record, User $actor, array $data): Model
    {
        Gate::forUser($actor)->authorize('managePublicContent', [User::class, $section]);
        $registry = app(PublicContentRegistry::class);
        abort_unless($record::class === $registry->model($section)::class, 404);
        if ($section === 'services-page') {
            abort_unless($record->exists && $record->getAttribute('key') === 'institution', 404);
        }
        $paths = [];
        try {
            return DB::transaction(function () use ($section, $record, $actor, $data, $registry, &$paths): Model {
                if ($record->exists) {
                    $record = $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
                }
                $attributes = array_intersect_key($data, $registry->fields($section, $record));
                foreach ($registry->uploadFields($section, $record) as $field) {
                    $upload = $attributes[$field] ?? null;
                    unset($attributes[$field]);
                    $remove = $data['remove_'.$field] ?? false;
                    $reuse = $data['reuse_'.$field] ?? null;
                    if ($reuse !== null && $reuse !== '') {
                        if ($field === 'file' || ! is_string($reuse) || ! preg_match('/^[a-f0-9]{64}$/D', $reuse) || $upload !== null || $remove) {
                            throw ValidationException::withMessages([$field => 'Pilih salah satu: unggah, hapus, atau gunakan gambar tersimpan.']);
                        }
                        $media = app(PublicMedia::class);
                        $path = $media->recover($actor, $reuse);
                        $this->validator->validate(new UploadedFile(Storage::disk('public_media')->path($path), basename($path), test: true), $field);
                        $attributes[$field] = $path;

                        continue;
                    }
                    if (! in_array($remove, [false, true, 0, 1, '0', '1'], true)) {
                        throw ValidationException::withMessages(['remove_'.$field => 'Pilihan hapus gambar tidak valid.']);
                    }
                    if ($field !== 'file' && $remove) {
                        if ($upload !== null) {
                            throw ValidationException::withMessages([$field => 'Pilih unggah atau hapus gambar, bukan keduanya.']);
                        }
                        $attributes[$field] = null;

                        continue;
                    }
                    if ($upload !== null && ! $upload instanceof UploadedFile) {
                        throw ValidationException::withMessages([$field => 'Berkas harus diunggah melalui formulir.']);
                    }
                    if (! $upload instanceof UploadedFile) {
                        continue;
                    }
                    $this->validator->validate($upload, $field);
                    $disk = $field === 'file' ? 'public_downloads' : 'public_media';
                    $path = Storage::disk($disk)->putFileAs($field === 'file' ? 'downloads' : 'media', $upload, bin2hex(random_bytes(20)).'.'.strtolower($upload->getClientOriginalExtension()), ['visibility' => 'private']);
                    if ($path === false) {
                        throw new RuntimeException('Penyimpanan berkas publik gagal.');
                    }
                    $paths[] = [$disk, $path];
                    if ($field === 'file') {
                        $attributes += ['file_path' => $path, 'stored_name' => basename($path), 'original_name' => basename(str_replace('\\', '/', $upload->getClientOriginalName())), 'mime_type' => $this->validator->mime($upload), 'file_size' => $upload->getSize(), 'uploaded_by' => $actor->id];
                    } else {
                        $attributes[$field] = $path;
                    }
                }
                if ($section === 'news' && ! $record->exists) {
                    $attributes['author_id'] = $actor->id;
                }
                $record->fill($attributes)->save();
                app(AuditRecorder::class)->record('PUBLIC_CONTENT_SAVED', $actor, $record, metadata: ['section' => $section]);
                DB::afterCommit(fn () => Log::notice('PUBLIC_CONTENT_SAVED', ['actor_id' => $actor->id, 'section' => $section, 'subject_id' => $record->getKey()]));

                return $record;
            });
        } catch (Throwable $exception) {
            foreach ($paths as [$disk, $path]) {
                Storage::disk($disk)->delete($path);
            }
            throw $exception;
        }
    }
}
