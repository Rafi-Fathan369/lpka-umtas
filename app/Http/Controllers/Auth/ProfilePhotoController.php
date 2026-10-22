<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Users\ProfilePhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfilePhotoController extends Controller
{
    public function __invoke(Request $request, ProfilePhoto $photos): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->canAccessApplication() && $photos->validPath($user, $user->avatar_path), 404);
        $disk = Storage::disk('public_media');
        abort_unless($disk->exists($user->avatar_path), 404);
        $mime = $disk->mimeType($user->avatar_path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($user->avatar_path, null, ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox"], 'inline');
    }
}
