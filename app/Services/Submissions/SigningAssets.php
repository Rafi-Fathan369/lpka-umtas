<?php

namespace App\Services\Submissions;

use App\Models\SigningAsset;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SigningAssets
{
    public function canManage(User $actor): bool
    {
        return $actor->canAccessApplication() && $actor->hasVerifiedEmail() && $actor->hasRole('kepala_lpka')
            && ! $actor->hasAnyRole(['mahasiswa', 'kepala_bagian']) && $actor->can('approve-head-submission');
    }

    /** @return Collection<string, SigningAsset> */
    public function current(User $actor): Collection
    {
        abort_unless($this->canManage($actor), 403);

        return SigningAsset::where('user_id', $actor->id)->where('is_current', true)->get()->keyBy('kind');
    }

    public function resolve(User $actor, int $id, string $kind): SigningAsset
    {
        abort_unless($this->canManage($actor), 403);
        $asset = SigningAsset::whereKey($id)->where('user_id', $actor->id)->where('kind', $kind)->where('is_current', true)->first();
        if (! $asset) {
            throw ValidationException::withMessages([$kind.'_asset_id' => 'Gambar tanda tangan atau stempel berubah. Muat ulang pengajuan dan pilih posisi kembali.']);
        }
        $this->path($asset);

        return $asset;
    }

    public function path(SigningAsset $asset): string
    {
        $relative = (string) $asset->getAttribute('file_path');
        abort_unless(preg_match('~^signing-assets/'.$asset->getAttribute('user_id').'/[a-f0-9]{40}\.(png|jpg)$~D', $relative) === 1, 404);
        $disk = Storage::disk('submissions');
        $root = realpath($disk->path(''));
        $path = realpath($disk->path($relative));
        abort_unless($root && $path && is_file($path) && str_starts_with(str_replace('\\', '/', $path), rtrim(str_replace('\\', '/', $root), '/').'/'), 404);
        abort_unless(filesize($path) === (int) $asset->getAttribute('file_size') && hash_equals((string) $asset->getAttribute('sha256'), (string) hash_file('sha256', $path)), 409, 'Gambar tersimpan berubah. Unggah ulang melalui Pengaturan Akun.');

        return $path;
    }
}
