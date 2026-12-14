<?php

use App\Models\Page;
use App\Models\PublicSiteSetting;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\PublicWebsiteSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([DivisionSeeder::class, PublicWebsiteSeeder::class]);
    Storage::fake('public_media');
});

function pageBannerPhoto(string $name): string
{
    return Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image($name), $name);
}

test('public profile news agenda and information banners reuse the published institutional photo and focal point', function (string $url) {
    $path = pageBannerPhoto('institution.jpg');
    Page::where('slug', 'tentang-lpka')->sole()->update([
        'banner_image' => $path, 'banner_alt' => 'Foto kampus resmi', 'banner_x' => 22, 'banner_y' => 64,
    ]);
    PublicSiteSetting::where('key', 'institution')->sole()->update([
        'hero_image' => pageBannerPhoto('home.jpg'), 'hero_alt' => 'Foto cadangan',
    ]);

    $response = $this->get($url)->assertOk()->assertSee('profile-hero-photo', false)
        ->assertSee(route('public.image', ['profile', 'tentang-lpka']), false)
        ->assertSee('object-position:22% 64%', false)->assertSee('Foto kampus resmi')
        ->assertDontSee('Foto cadangan')->assertDontSee($path);
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $dom = new DOMXPath($document);
    expect($dom->query('//h1')->length)->toBe(1)
        ->and($dom->query('//section[contains(@class,"profile-hero")]//h1[@id="page-heading"]')->length)->toBe(1)
        ->and($dom->query('//section[contains(@class,"profile-hero")][contains(@class,"has-photo")]/img')->length)->toBe(1);
    $this->get(route('public.image', ['profile', 'tentang-lpka']))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
})->with([
    '/profil/struktur-organisasi', '/profil/tugas-fungsi', '/agenda', '/berita',
    '/kuesioner', '/portal', '/unduhan', '/kontak',
]);

test('unpublished missing or invalid profile banners fall back to the validated home photo', function (string $condition) {
    $banner = pageBannerPhoto('about.jpg');
    if ($condition === 'missing') {
        $banner = 'media/missing.jpg';
    } elseif ($condition === 'invalid') {
        $banner = 'media/invalid.png';
        Storage::disk('public_media')->put($banner, '<html>PRIVATE-INVALID-IMAGE</html>');
    }
    Page::where('slug', 'tentang-lpka')->sole()->update([
        'banner_image' => $banner, 'banner_alt' => 'DORMANT-BANNER-ALT', 'is_active' => $condition !== 'unpublished',
    ]);
    PublicSiteSetting::where('key', 'institution')->sole()->update([
        'hero_image' => pageBannerPhoto('fallback.jpg'), 'hero_alt' => 'Foto beranda resmi',
    ]);

    foreach (['/profil/struktur-organisasi', '/berita', '/portal'] as $url) {
        $this->get($url)->assertOk()->assertSee('profile-hero-photo')->assertSee('Foto beranda resmi')
            ->assertSee(route('public.image', ['hero', 'institution']), false)
            ->assertDontSee('DORMANT-BANNER-ALT')->assertDontSee('PRIVATE-INVALID-IMAGE')
            ->assertDontSee(route('public.image', ['profile', 'tentang-lpka']), false);
    }
    $this->get(route('public.image', ['profile', 'tentang-lpka']))->assertNotFound();
})->with(['unpublished', 'missing', 'invalid']);

test('missing institutional photos retain readable banners without broken image URLs', function () {
    Page::where('slug', 'tentang-lpka')->sole()->update(['banner_image' => 'media/missing.jpg']);
    PublicSiteSetting::where('key', 'institution')->sole()->update(['hero_image' => 'media/missing-home.jpg']);

    foreach (['/profil/struktur-organisasi', '/agenda', '/berita', '/kontak'] as $url) {
        $this->get($url)->assertOk()->assertSee('profile-hero')->assertSee('id="page-heading"', false)
            ->assertDontSee('profile-hero-photo')->assertDontSee('/media/profile/', false)->assertDontSee('/media/hero/', false);
    }
});

test('sharing a public banner does not copy images or change CMS records', function () {
    Page::where('slug', 'tentang-lpka')->sole()->update([
        'banner_image' => pageBannerPhoto('institution.jpg'), 'banner_alt' => 'Foto kampus resmi',
    ]);
    $pages = Page::orderBy('id')->get()->map->getAttributes()->all();
    $settings = PublicSiteSetting::orderBy('id')->get()->map->getAttributes()->all();
    $files = Storage::disk('public_media')->allFiles();

    $this->get('/profil/struktur-organisasi')->assertOk();
    $this->get('/agenda')->assertOk();
    $this->get('/berita')->assertOk();

    expect(Page::orderBy('id')->get()->map->getAttributes()->all())->toBe($pages)
        ->and(PublicSiteSetting::orderBy('id')->get()->map->getAttributes()->all())->toBe($settings)
        ->and(Storage::disk('public_media')->allFiles())->toBe($files);
});
