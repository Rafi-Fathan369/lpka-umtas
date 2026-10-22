<?php

namespace App\Http\Controllers\PublicWebsite;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Download;
use App\Models\OrganizationMember;
use App\Models\Ormawa;
use App\Models\Page;
use App\Models\Post;
use App\Models\PublicSiteSetting;
use App\Models\ServiceType;
use App\Services\PublicWebsite\PublicMedia;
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
            'profile' => [Page::published()->where('slug', 'tentang-lpka')->where('slug', $identifier)->firstOrFail(), 'banner_image'],
            'service' => [ServiceType::publiclyAvailable()->where('slug', $identifier)->firstOrFail(), 'photo_path'],
            'services' => [PublicSiteSetting::where('key', 'institution')->where('key', $identifier)->firstOrFail(), 'services_hero_image'],
            'hero' => [PublicSiteSetting::where('key', 'institution')->where('key', $identifier)->firstOrFail(), 'hero_image'],
            'greeting' => [PublicSiteSetting::where('key', 'institution')->where('key', $identifier)->where('greeting_is_active', true)->whereNotNull('greeting_name')->whereNotNull('greeting_position')->whereNotNull('greeting_content')->firstOrFail(), 'greeting_photo'],
            'structure' => [PublicSiteSetting::where('key', 'institution')->where('key', $identifier)->firstOrFail(), 'structure_image'],
            'ormawa' => [Ormawa::active()->where('slug', $identifier)->firstOrFail(), 'logo'],
            'division' => [Division::active()->where('slug', $identifier)->firstOrFail(), 'hero_image'],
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
        $path = app(PublicMedia::class)->path($record->getAttribute($field));
        abort_if($path === null, 404);

        return response()->file(Storage::disk('public_media')->path($path), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-cache']);
    }
}
