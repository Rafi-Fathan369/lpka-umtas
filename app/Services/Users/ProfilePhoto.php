<?php

namespace App\Services\Users;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class ProfilePhoto
{
    public function store(User $user, UploadedFile $photo): string
    {
        Validator::make(['photo' => $photo], ['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096']], [
            'photo.image' => 'Foto harus berupa gambar JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.dimensions' => 'Resolusi foto maksimal 4096 × 4096 piksel.',
        ])->validate();

        $path = $photo->store('avatars/'.$user->id, 'public_media');
        if (! is_string($path)) {
            throw new RuntimeException('Foto tidak berhasil disimpan. Silakan coba lagi.');
        }

        return $path;
    }

    public function validPath(User $user, ?string $path): bool
    {
        return is_string($path) && preg_match('~\Aavatars/'.preg_quote((string) $user->id, '~').'/[a-zA-Z0-9]{40}\.(?:jpg|jpeg|png|webp)\z~D', $path) === 1;
    }

    public function remove(User $user, ?string $path): void
    {
        if ($this->validPath($user, $path)) {
            Storage::disk('public_media')->delete($path);
        }
    }
}
