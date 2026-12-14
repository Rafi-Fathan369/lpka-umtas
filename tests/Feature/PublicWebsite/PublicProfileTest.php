<?php

use App\Actions\PublicWebsite\PopulatePublicProfileAction;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\OrganizationMember;
use App\Models\Page;
use App\Models\PublicSiteSetting;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\PublicWebsite\PublicProfileContent;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\PublicWebsiteSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed([DivisionSeeder::class, PublicWebsiteSeeder::class]);
    Storage::fake('public_media');
    $this->profileAdmin = User::factory()->create()->assignRole('super_admin');
});

function profileDocument(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

test('supplied profile content populates existing rows exactly once preserving accounts photographs and other pages', function () {
    $head = OrganizationMember::where('position', 'Kepala LPKA')->sole();
    $path = Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image('head.jpg'), 'head.jpg');
    $head->update(['photo' => $path, 'photo_alt' => 'Foto resmi tersimpan', 'photo_x' => 24, 'photo_y' => 36]);
    $users = User::orderBy('id')->get()->map->getAttributes()->all();
    $divisions = Division::orderBy('id')->get()->map->getAttributes()->all();
    $guide = Page::where('slug', 'panduan')->sole()->getAttributes();
    $action = app(PopulatePublicProfileAction::class);
    expect($action->execute($this->profileAdmin)['changed'])->toBe(7);
    foreach (PublicProfileContent::pages() as $slug => $data) {
        $page = Page::where('slug', $slug)->sole();
        foreach ($data as $key => $value) {
            expect($page->getAttribute($key))->toBe($value);
        }
        $response = $this->get(route('public.profile', $slug))->assertOk()->assertDontSee('URL-GAMBAR-');
        foreach (['content', 'role_content'] as $key) {
            foreach (PublicProfileContent::paragraphs($data[$key] ?? null) as $text) {
                $response->assertSee($text);
            }
        }
        foreach (['goals', 'activities', 'functions', 'programs'] as $key) {
            foreach (PublicProfileContent::lines($data[$key] ?? null) as $text) {
                $response->assertSee($text);
            }
        }
    }
    $audits = AuditLog::count();
    expect($action->execute($this->profileAdmin)['changed'])->toBe(0)->and(AuditLog::count())->toBe($audits);
    $this->seed(PublicWebsiteSeeder::class);
    expect(OrganizationMember::count())->toBe(4)->and(Page::count())->toBe(5)
        ->and($head->fresh()->photo)->toBe($path)->and($head->fresh()->photo_x)->toBe(24)
        ->and(User::orderBy('id')->get()->map->getAttributes()->all())->toBe($users)
        ->and(Division::orderBy('id')->get()->map->getAttributes()->all())->toBe($divisions)
        ->and(Page::where('slug', 'panduan')->sole()->getAttributes())->toBe($guide);
    Storage::disk('public_media')->assertExists($path);
});

test('about reuses only a valid existing published home photograph without copying bytes and preserves a configured banner', function () {
    $path = Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image('campus.png'), 'campus.png');
    PublicSiteSetting::where('key', 'institution')->sole()->update(['hero_image' => $path, 'hero_alt' => 'Foto kampus resmi']);
    $action = app(PopulatePublicProfileAction::class);
    $action->execute($this->profileAdmin);
    $page = Page::where('slug', 'tentang-lpka')->sole();
    expect($page->banner_image)->toBe($path)->and(Storage::disk('public_media')->allFiles())->toHaveCount(1);
    $this->get(route('public.profile', 'tentang-lpka'))->assertOk()->assertSee('Foto kampus resmi')->assertSee('profile-hero-photo')->assertDontSee($path);
    PublicSiteSetting::where('key', 'institution')->sole()->update(['hero_image' => null]);
    expect($action->execute($this->profileAdmin)['changed'])->toBe(0)->and($page->fresh()->banner_image)->toBe($path);
});

test('ambiguous management rows abort the entire content import without partial writes', function () {
    $division = Division::where('code', 'PMB')->sole();
    OrganizationMember::create(['division_id' => $division->id, 'position' => 'Referensi lain', 'sort_order' => 5, 'is_active' => false]);
    $pages = Page::orderBy('id')->get()->map->getAttributes()->all();
    $members = OrganizationMember::orderBy('id')->get()->map->getAttributes()->all();
    $audits = AuditLog::count();
    expect(fn () => app(PopulatePublicProfileAction::class)->execute($this->profileAdmin))->toThrow(ValidationException::class);
    expect(Page::orderBy('id')->get()->map->getAttributes()->all())->toBe($pages)
        ->and(OrganizationMember::orderBy('id')->get()->map->getAttributes()->all())->toBe($members)
        ->and(AuditLog::count())->toBe($audits);
});

test('three profile destinations appear in desktop mobile and cross navigation and the old vision URL redirects', function () {
    $response = $this->get(route('public.profile', 'tentang-lpka'))->assertOk()->assertDontSee('Visi &amp; Misi', false);
    $dom = profileDocument($response->getContent());
    $dropdowns = $dom->query('//header//details[contains(@class,"public-dropdown")][summary="Profil"]/ul');
    expect($dropdowns->length)->toBe(2);
    foreach ($dropdowns as $dropdown) {
        expect($dropdown->getElementsByTagName('a')->length)->toBe(3);
    }
    expect($dom->query('//nav[@aria-label="Halaman profil"]//a')->length)->toBe(3)
        ->and($dom->query('//h1[@id="page-heading"]')->length)->toBe(1);
    $this->get(route('public.profile', 'visi-misi'))->assertStatus(301)->assertRedirect(route('public.profile', 'tentang-lpka'));
    $this->get(route('public.profile', 'unknown'))->assertNotFound();
});

test('interactive structure shows exact supplied names under the real division relationships even with an official chart', function () {
    app(PopulatePublicProfileAction::class)->execute($this->profileAdmin);
    $path = Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image('chart.png'), 'chart.png');
    PublicSiteSetting::where('key', 'institution')->sole()->update(['structure_image' => $path, 'structure_image_alt' => 'Bagan resmi']);
    $response = $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertDontSee('Wakil Rektor III');
    $dom = profileDocument($response->getContent());
    expect($dom->query('//*[@data-profile-member]')->length)->toBe(4)
        ->and($dom->query('//ul[contains(@class,"profile-tree-children")]/li')->length)->toBe(3)
        ->and($dom->query('//details[contains(@class,"profile-member-details")]/summary')->length)->toBe(4)
        ->and($dom->query('//span[contains(@class,"profile-member-initials")]')->length)->toBe(4);
    $response->assertSeeInOrder(['Ir. Muhammad Taufiq, M.Kom', 'Indra Gunawan, MSN., Ph.D', 'Endah Nurmahmudah, S.Si., MM', 'Neni Sholihat, M.Psi', 'Bagan resmi']);
    foreach (PublicProfileContent::members() as $code => $data) {
        $response->assertSee($data['name'])->assertSee($data['position'])->assertSee($data['description']);
        if ($code !== 'HEAD') {
            expect(OrganizationMember::where('name', $data['name'])->sole()->division->code)->toBe($code);
        }
    }
});

test('profile CMS updates goals roles activities functions and complete programs as escaped plain text', function () {
    $about = Page::where('slug', 'tentang-lpka')->sole();
    $this->actingAs($this->profileAdmin)->put(route('public-content.update', ['pages', $about->id]), [
        'title' => 'Tentang LPKA', 'content' => "Paragraf pertama.\n\nParagraf kedua.", 'is_active' => true,
        'goals' => "Tujuan satu\nTujuan dua", 'role_content' => 'Peran hasil suntingan', 'activities' => '<script>alert(1)</script>',
    ])->assertSessionHasNoErrors()->assertRedirect();
    $this->get(route('public.profile', 'tentang-lpka'))->assertOk()->assertSee('Paragraf pertama.')->assertSee('Paragraf kedua.')
        ->assertSeeInOrder(['Tujuan satu', 'Tujuan dua', 'Peran hasil suntingan'])->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)', false);
    $duties = Page::where('slug', 'tugas-fungsi')->sole();
    $this->put(route('public-content.update', ['pages', $duties->id]), ['title' => $duties->title, 'is_active' => true, 'functions' => "Fungsi satu\nFungsi dua", 'programs' => "Program resmi satu\nProgram resmi dua"])->assertSessionHasNoErrors()->assertRedirect();
    $this->get(route('public.profile', 'tugas-fungsi'))->assertOk()->assertSeeInOrder(['Fungsi satu', 'Fungsi dua', 'Program resmi satu', 'Program resmi dua']);
    $this->get(route('public-content.edit', ['pages', $about->id]))->assertOk()->assertSee('name="goals"', false)->assertSee('name="banner_image"', false)->assertDontSee('name="programs"', false);
    $this->get(route('public-content.edit', ['pages', $duties->id]))->assertOk()->assertSee('name="programs"', false)->assertDontSee('name="banner_image"', false);
    $this->put(route('public-content.update', ['pages', $duties->id]), ['title' => $duties->title, 'is_active' => true, 'goals' => 'Wrong page', 'remove_banner_image' => true])->assertSessionHasErrors(['goals', 'remove_banner_image']);
});

test('banner upload positioning replacement removal and publication boundaries retain previous bytes', function () {
    $page = Page::where('slug', 'tentang-lpka')->sole();
    $payload = ['title' => $page->title, 'is_active' => true, 'banner_image' => UploadedFile::fake()->image('official.jpg', 1800, 900), 'banner_alt' => 'Foto lembaga resmi', 'banner_x' => 22, 'banner_y' => 64];
    $this->actingAs($this->profileAdmin)->put(route('public-content.update', ['pages', $page->id]), $payload)->assertSessionHasNoErrors()->assertRedirect();
    $old = $page->fresh()->banner_image;
    $this->get(route('public.profile', $page->slug))->assertOk()->assertSee('object-position:22% 64%', false)->assertSee('Foto lembaga resmi')->assertDontSee($old);
    $url = route('public.image', ['profile', $page->slug]);
    $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route('public-content.edit', ['pages', $page->id]))->assertOk()->assertSee('data-profile-photo-editor', false)->assertSee(route('public-content.media-preview', ['pages', $page->id, 'banner_image'], false), false);
    $this->put(route('public-content.update', ['pages', $page->id]), array_replace($payload, ['banner_image' => UploadedFile::fake()->image('replacement.webp')]))->assertSessionHasNoErrors()->assertRedirect();
    $new = $page->fresh()->banner_image;
    expect($old)->not->toBe($new);
    $page->update(['is_active' => false]);
    $this->get($url)->assertNotFound();
    $this->put(route('public-content.update', ['pages', $page->id]), ['title' => $page->title, 'is_active' => true, 'remove_banner_image' => true])->assertSessionHasNoErrors()->assertRedirect();
    $this->get($url)->assertNotFound();
    $this->get(route('public.profile', $page->slug))->assertOk()->assertDontSee('profile-hero-photo')->assertSee('Logo resmi LPKA');
    Storage::disk('public_media')->assertExists([$old, $new]);
});

test('portrait positioning and description are CMS managed and invalid photo references use initials', function () {
    $head = OrganizationMember::where('position', 'Kepala LPKA')->sole();
    $payload = ['name' => 'Nama resmi', 'position' => $head->position, 'description' => 'Ringkasan resmi', 'sort_order' => 1, 'is_active' => true, 'photo' => UploadedFile::fake()->image('head.png'), 'photo_alt' => 'Foto kepala', 'photo_x' => 40, 'photo_y' => 20];
    $this->actingAs($this->profileAdmin)->put(route('public-content.update', ['organization', $head->id]), $payload)->assertSessionHasNoErrors()->assertRedirect();
    $old = $head->fresh()->photo;
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertSee('object-position:40% 20%', false)->assertSee('Ringkasan resmi');
    $this->get(route('public-content.edit', ['organization', $head->id]))->assertOk()->assertSee('data-profile-photo-editor', false)->assertSee('name="photo_y"', false);
    $this->put(route('public-content.update', ['organization', $head->id]), array_replace($payload, ['photo' => null, 'remove_photo' => true]))->assertSessionHasNoErrors()->assertRedirect();
    Storage::disk('public_media')->assertExists($old);
    $this->get(route('public.image', ['organization', $head->id]))->assertNotFound();
    $head->update(['photo' => 'URL-GAMBAR-1']);
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertSee('Avatar inisial Nama resmi')->assertDontSee('URL-GAMBAR-1');
});

test('profile media rejects invalid MIME oversized files path injection and focal coordinates', function () {
    $page = Page::where('slug', 'tentang-lpka')->sole();
    $this->actingAs($this->profileAdmin);
    $base = ['title' => $page->title, 'is_active' => true, 'banner_alt' => 'Alt'];
    foreach ([UploadedFile::fake()->create('not-photo.png', 1, 'text/plain'), UploadedFile::fake()->image('huge.png')->size(4097)] as $upload) {
        $this->put(route('public-content.update', ['pages', $page->id]), $base + ['banner_image' => $upload])->assertSessionHasErrors('banner_image');
    }
    $this->put(route('public-content.update', ['pages', $page->id]), $base + ['banner_image' => '../../secret.png'])->assertSessionHasErrors('banner_image');
    $this->put(route('public-content.update', ['pages', $page->id]), $base + ['banner_x' => 101, 'banner_y' => -1])->assertSessionHasErrors(['banner_x', 'banner_y']);
    expect($page->fresh()->banner_image)->toBeNull();
    expect(Storage::disk('public_media')->allFiles())->toBe([]);
});

test('nonadministrators cannot mutate profile content upload photos or import supplied data', function (string $role) {
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::firstOrFail()->id : null])->assignRole($role);
    $page = Page::where('slug', 'tentang-lpka')->sole();
    $this->actingAs($actor)->get(route('public-content.edit', ['pages', $page->id]))->assertForbidden();
    $this->put(route('public-content.update', ['pages', $page->id]), ['title' => 'Hacked', 'is_active' => true])->assertForbidden();
    expect(fn () => app(PopulatePublicProfileAction::class)->execute($actor))->toThrow(AuthorizationException::class);
    expect($page->fresh()->title)->toBe('Tentang LPKA');
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('guest CMS access is denied and deactivated organization entries are absent from page and asset routes', function () {
    $page = Page::where('slug', 'tentang-lpka')->sole();
    $this->put(route('public-content.update', ['pages', $page->id]), ['title' => 'Hacked', 'is_active' => true])->assertRedirect(route('login'));
    $head = OrganizationMember::where('position', 'Kepala LPKA')->sole();
    $head->update(['name' => 'Unpublished person', 'is_active' => false]);
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertDontSee('Unpublished person');
    $this->get(route('public.image', ['organization', $head->id]))->assertNotFound();
    $this->get(route('public-content.media-preview', ['organization', $head->id, 'photo']))->assertRedirect(route('login'));
});

test('profile import command requires a verified authorized active actor and safely reruns', function () {
    $this->artisan('lpka:profile-content')->assertFailed();
    $inactive = User::factory()->create(['is_active' => false])->assignRole('super_admin');
    $this->artisan('lpka:profile-content', ['--actor' => $inactive->id])->assertFailed();
    $this->artisan('lpka:profile-content', ['--actor' => $this->profileAdmin->id])->expectsOutputToContain('7 perubahan')->assertSuccessful();
    $this->artisan('lpka:profile-content', ['--actor' => $this->profileAdmin->id])->expectsOutputToContain('0 perubahan')->assertSuccessful();
});

test('profile audited write failure rolls back all content and retains photographs', function () {
    $pages = Page::orderBy('id')->get()->map->getAttributes()->all();
    $members = OrganizationMember::orderBy('id')->get()->map->getAttributes()->all();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('Audit unavailable'));
    expect(fn () => app(PopulatePublicProfileAction::class)->execute($this->profileAdmin))->toThrow(RuntimeException::class);
    expect(Page::orderBy('id')->get()->map->getAttributes()->all())->toBe($pages)
        ->and(OrganizationMember::orderBy('id')->get()->map->getAttributes()->all())->toBe($members);
});
