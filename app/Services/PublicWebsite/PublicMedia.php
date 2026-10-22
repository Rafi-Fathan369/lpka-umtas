<?php

namespace App\Services\PublicWebsite;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mime\MimeTypes;

class PublicMedia
{
    public function path(mixed $reference): ?string
    {
        if (! is_string($reference)) {
            return null;
        }
        // Compatibility stays within the existing disk, never another storage domain.
        $path = preg_replace('#^public-media/#', '', $reference);
        if (! is_string($path) || ! preg_match('#^media/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$#D', $path)) {
            return null;
        }
        $disk = Storage::disk('public_media');
        $root = realpath($disk->path(''));
        $absolute = realpath($disk->path($path));
        if ($root === false || $absolute === false || ! is_file($absolute)
            || ! str_starts_with(str_replace('\\', '/', $absolute), rtrim(str_replace('\\', '/', $root), '/').'/')) {
            return null;
        }
        $mime = MimeTypes::getDefault()->guessMimeType($absolute);
        $dimensions = @getimagesize($absolute);

        return in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            && in_array($mime, MimeTypes::getDefault()->getMimeTypes(pathinfo($path, PATHINFO_EXTENSION)), true)
            && $dimensions !== false && $dimensions[0] > 0 && $dimensions[1] > 0 ? $path : null;
    }

    public function status(mixed $reference): string
    {
        if (blank($reference)) {
            return 'Belum ada referensi gambar tersimpan.';
        }

        return $this->path($reference) !== null ? 'Gambar tersimpan dan dapat dibaca.' : 'Referensi gambar tidak valid atau berkas tidak ditemukan. Periksa media; berkas lama tidak dihapus.';
    }

    public function authorizeRecovery(User $actor): void
    {
        Gate::forUser($actor)->authorize('managePublicContent', [User::class, 'news']);
        Gate::forUser($actor)->authorize('managePublicContent', [User::class, 'settings']);
    }

    /** @return array<string, string> Opaque token => existing unreferenced image path */
    public function recoverable(): array
    {
        $references = [];
        if (DB::getSchemaBuilder()->hasColumn('service_types', 'photo_path')) {
            foreach (DB::table('service_types')->whereNotNull('photo_path')->pluck('photo_path') as $reference) {
                if (is_string($reference)) {
                    $references[$reference] = true;
                }
            }
        }
        $registry = app(PublicContentRegistry::class);
        foreach (PublicContentRegistry::SECTIONS as $section) {
            foreach ($registry->fields($section) as $field => $definition) {
                if ($definition['type'] !== 'image') {
                    continue;
                }
                // Include deleted/unpublished owners; their bytes are not unassigned.
                foreach (DB::table($registry->model($section)->getTable())->whereNotNull($field)->pluck($field) as $reference) {
                    if (is_string($reference)) {
                        $references[preg_replace('#^public-media/#', '', $reference) ?? $reference] = true;
                    }
                }
            }
        }
        $files = [];
        foreach (Storage::disk('public_media')->files('media') as $path) {
            if (! isset($references[$path]) && $this->path($path) !== null && Storage::disk('public_media')->size($path) <= 4 * 1024 * 1024) {
                $files[hash('sha256', $path)] = $path;
            }
        }
        ksort($files);

        return $files;
    }

    public function recover(User $actor, string $token): string
    {
        $this->authorizeRecovery($actor);
        $path = $this->recoverable()[$token] ?? null;
        abort_unless(is_string($path), 422, 'Gambar pemulihan tidak tersedia; muat ulang daftar.');

        return $path;
    }
}
