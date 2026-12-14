<?php

namespace App\Http\Controllers\PublicWebsite;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PublicWebsite\PublicContentRegistry;
use App\Services\PublicWebsite\PublicMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicMediaPreviewController extends Controller
{
    public function image(string $section, string $record, string $field, PublicContentRegistry $registry, PublicMedia $media): BinaryFileResponse
    {
        Gate::authorize('managePublicContent', [User::class, $section]);
        abort_unless(($registry->fields($section)[$field]['type'] ?? null) === 'image', 404);
        $owner = $registry->model($section)->newQuery()->findOrFail($record);

        return $this->response($media->path($owner->getAttribute($field)));
    }

    public function recovery(Request $request, string $token, PublicMedia $media): BinaryFileResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $this->response($media->recover($actor, $token));
    }

    private function response(?string $path): BinaryFileResponse
    {
        abort_if($path === null, 404);

        return response()->file(Storage::disk('public_media')->path($path), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
    }
}
