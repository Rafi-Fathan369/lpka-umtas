<?php

namespace App\Actions\PublicWebsite;

use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\PublicWebsite\PublicContentRegistry;
use App\Services\PublicWebsite\PublicUploadValidator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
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
        $paths = [];
        try {
            return DB::transaction(function () use ($section, $record, $actor, $data, $registry, &$paths): Model {
                $attributes = array_intersect_key($data, $registry->fields($section));
                foreach (['thumbnail', 'photo', 'hero_image', 'file'] as $field) {
                    $upload = $attributes[$field] ?? null;
                    unset($attributes[$field]);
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
