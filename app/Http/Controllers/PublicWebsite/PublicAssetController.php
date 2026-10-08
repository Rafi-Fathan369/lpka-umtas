<?php

namespace App\Http\Controllers\PublicWebsite;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\OrganizationMember;
use App\Models\Ormawa;
use App\Models\Page;
use App\Models\Post;
use App\Models\PublicSiteSetting;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicAssetController extends Controller
{
    public function download(string $slug): StreamedResponse
    {
        $download = Download::published()->where('slug', $slug)->firstOrFail();
        $path = $download->getAttribute('file_path');
        abort_unless(is_string($path) && preg_match('/^downloads\/[a-zA-Z0-9_-]+\.(pdf|docx|xlsx)$/D', $path), 404);
        abort_unless(Storage::disk('public_downloads')->exists($path), 404);

        return Storage::disk('public_downloads')->download($path, $download->getAttribute('original_name'), ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function image(string $kind, string $identifier): BinaryFileResponse
    {
        [$record, $field] = match ($kind) {
            'hero' => [PublicSiteSetting::where('key', 'institution')->where('key', $identifier)->firstOrFail(), 'hero_image'],
            'greeting' => [PublicSiteSetting::where('key', 'institution')->where('key', $identifier)->where('greeting_is_active', true)->whereNotNull('greeting_name')->whereNotNull('greeting_position')->whereNotNull('greeting_content')->firstOrFail(), 'greeting_photo'],
            'structure' => [PublicSiteSetting::where('key', 'institution')->where('key', $identifier)->firstOrFail(), 'structure_image'],
            'ormawa' => [Ormawa::active()->where('slug', $identifier)->firstOrFail(), 'logo'],
            'post' => [Post::published()->where('slug', $identifier)->firstOrFail(), 'thumbnail'],
            'organization' => [OrganizationMember::where('is_active', true)->whereKey($identifier)->firstOrFail(), 'photo'],
            default => abort(404),
        };
        if ($kind === 'structure') {
            abort_unless(Page::published()->where('slug', 'struktur-organisasi')->exists(), 404);
        }
        if ($kind === 'greeting') {
            abort_unless($record instanceof PublicSiteSetting && $record->hasPublishedGreeting(), 404);
        }
        $path = $record->getAttribute($field);
        abort_unless(is_string($path) && preg_match('/^media\/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/D', $path), 404);
        abort_unless(Storage::disk('public_media')->exists($path), 404);

        return response()->file(Storage::disk('public_media')->path($path), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-cache']);
    }
}
