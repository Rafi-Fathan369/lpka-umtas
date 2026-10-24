<?php

use App\Models\Agenda;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\OrganizationMember;
use App\Models\Ormawa;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PublicSiteSetting;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\User;
use App\Services\PublicWebsite\PublicMedia;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\PublicWebsiteSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([DivisionSeeder::class, PublicWebsiteSeeder::class]);
    Storage::fake('public_media');
});

function divisionDocument(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

test('division heroes reuse approved homepage photography and prefer their own CMS photo', function (string $code) {
    $division = Division::where('code', $code)->sole();
    $site = PublicSiteSetting::where('key', 'institution')->sole();
    $campus = Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image('campus.jpg', 1600, 900), 'campus.jpg');
    $site->update(['hero_image' => $campus, 'hero_alt' => 'Dokumentasi kampus dari CMS']);
    $division->update(['hero_image' => null]);
    $response = $this->get(route('public.division', $division->slug))->assertOk()->assertSee('Dokumentasi kampus dari CMS')->assertDontSee($campus);
    $dom = divisionDocument($response->getContent());
    $image = $dom->query('//section[contains(@class,"division-hero")]//img')->item(0);
    expect($image->getAttribute('src'))->toBe(route('public.image', ['hero', 'institution'], false));
    expect($image->getAttribute('fetchpriority'))->toBe('high')->and($dom->query('//h1')->length)->toBe(1);
    $own = Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image('division.jpg'), 'division.jpg');
    $division->update(['hero_image' => $own, 'hero_alt' => 'Foto khusus bagian']);
    $dom = divisionDocument($this->get(route('public.division', $division->slug))->assertOk()->assertSee('Foto khusus bagian')->assertDontSee($own)->getContent());
    expect($dom->query('//section[contains(@class,"division-hero")]//img')->item(0)->getAttribute('src'))->toBe(route('public.image', ['division', $division->slug], false));
    expect($division->fresh()->hero_image)->toBe($own)->and($site->fresh()->hero_image)->toBe($campus);
})->with(['PMB', 'KWI', 'KAL']);

test('short hero copy retains the complete CMS description alongside duties in the profile', function () {
    $division = Division::where('code', 'PMB')->sole();
    $description = str_repeat('Informasi resmi bagian untuk mahasiswa. ', 12);
    $division->update(['description' => $description, 'duties' => 'Tugas resmi bagian tetap tersedia.']);
    $response = $this->get(route('public.division', $division->slug))->assertOk()->assertSee('Tugas resmi bagian tetap tersedia.');
    $dom = divisionDocument($response->getContent());
    expect(mb_strlen(trim($dom->query('//p[contains(@class,"division-intro")]')->item(0)->textContent)))->toBeLessThan(mb_strlen($description));
    expect(trim($dom->query('//p[@class="division-profile-summary"]')->item(0)->textContent))->toBe(trim($description));
    expect($division->fresh()->description)->toBe($description);
});

test('desktop and mobile navigation move ORMAWA presentation to PMB and retain old public links', function () {
    $ormawa = Ormawa::factory()->create(['is_active' => true]);
    $dom = divisionDocument($this->get(route('home'))->assertOk()->getContent());
    foreach (['Navigasi utama', 'Navigasi publik mobile'] as $label) {
        $prefix = '//nav[@aria-label="'.$label.'"]';
        expect($dom->query($prefix.'//summary[normalize-space()="ORMAWA"]')->length)->toBe(0)
            ->and($dom->query($prefix.'//a[@href="'.route('public.division', 'penalaran-minat-dan-bakat').'"]')->length)->toBe(1);
    }
    $this->get(route('public.ormawas'))->assertOk()->assertSee($ormawa->name);
    $this->get(route('public.ormawas', ['kategori' => $ormawa->category->value]))->assertOk()->assertSee($ormawa->name);
    $this->get(route('public.ormawa', $ormawa->slug))->assertOk()->assertSee($ormawa->name);
    $ormawa->update(['is_active' => false]);
    $this->get(route('public.ormawa', $ormawa->slug))->assertNotFound();
});

test('each active division has one heading usable anchors and an honest empty photo state', function (string $code) {
    $division = Division::where('code', $code)->firstOrFail();
    $division->update(['description' => null, 'duties' => null, 'hero_image' => 'media/missing.png']);
    OrganizationMember::where('division_id', $division->id)->update(['is_active' => false]);
    $response = $this->get(route('public.division', $division->slug))->assertOk()->assertSee('Pengelola Bagian')
        ->assertDontSee('Gambar belum tersedia')->assertDontSee('Belum ada berita');
    $dom = divisionDocument($response->getContent());
    expect($dom->query('//main//h1[@id="page-heading"]')->length)->toBe(1)
        ->and($dom->query('//div[contains(@class,"division-media-hero")]//img')->length)->toBe(0)
        ->and($dom->query('//section[@id="division-services"]')->length)->toBe(1)
        ->and($dom->query('//section[@id="division-news" or @id="division-agendas"]')->length)->toBe(0)
        ->and($dom->query('//section[@id="division-organizations"]')->length)->toBe($code === 'PMB' ? 1 : 0);
    foreach ($dom->query('//nav[@aria-label="Isi halaman bagian"]//a') as $link) {
        expect($dom->query('//*[@id="'.substr($link->getAttribute('href'), 1).'"]')->length)->toBe(1);
    }
    $this->get(route('public.image', ['division', $division->slug]))->assertNotFound();
    $division->update(['is_active' => false]);
    $this->get(route('public.division', $division->slug))->assertNotFound();
})->with(['PMB', 'KWI', 'KAL']);

test('manager information uses active same-division references rather than private accounts', function () {
    $division = Division::where('code', 'KWI')->firstOrFail();
    $photo = Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image('manager.png'), 'manager.png');
    $manager = OrganizationMember::where('division_id', $division->id)->firstOrFail();
    $manager->update(['name' => 'Nama resmi dari CMS', 'photo' => $photo, 'photo_alt' => 'Potret resmi pengelola']);
    OrganizationMember::create(['division_id' => $division->id, 'name' => 'HIDDEN-INACTIVE-MANAGER', 'position' => 'Referensi', 'is_active' => false]);
    OrganizationMember::where('division_id', '!=', $division->id)->update(['name' => 'HIDDEN-FOREIGN-MANAGER']);
    User::factory()->create(['name' => 'HIDDEN-ACCOUNT-NAME', 'division_id' => $division->id])->assignRole('kepala_bagian');
    $response = $this->get(route('public.division', $division->slug))->assertOk()->assertSee('Nama resmi dari CMS')
        ->assertSee('Potret resmi pengelola')->assertDontSee('HIDDEN-')->assertDontSee($photo);
    $dom = divisionDocument($response->getContent());
    expect($dom->query('//aside//img[@loading="lazy"]')->length)->toBe(1);
    $this->get(route('public.image', ['organization', $manager->id]))->assertOk();
    $manager->update(['is_active' => false]);
    $this->get(route('public.division', $division->slug))->assertOk()->assertDontSee('Nama resmi dari CMS');
    $this->get(route('public.image', ['organization', $manager->id]))->assertNotFound();
});

test('division services retain readiness exact external URL and existing detail destinations', function () {
    $division = Division::where('code', 'PMB')->firstOrFail();
    $service = ServiceType::factory()->create(['division_id' => $division->id, 'name' => 'Pengajuan resmi']);
    ServiceWorkflowStep::factory()->for($service)->create();
    $external = ServiceType::factory()->create(['division_id' => $division->id, 'name' => 'Prestasi eksternal', 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://docs.google.com/forms/d/e/actual/viewform?usp=sharing', 'external_cta_label' => 'Isi Formulir Prestasi']);
    $unready = ServiceType::factory()->create(['division_id' => $division->id, 'name' => 'Informasi belum siap']);
    ServiceType::factory()->create(['division_id' => $division->id, 'name' => 'HIDDEN-INACTIVE', 'is_active' => false]);
    ServiceType::factory()->create(['division_id' => $division->id, 'name' => 'HIDDEN-PRIVATE', 'is_public' => false]);
    ServiceType::factory()->create(['name' => 'HIDDEN-FOREIGN']);
    $before = $service->fresh()->getAttributes();
    $response = $this->get(route('public.division', $division->slug))->assertOk()->assertSee('Pengajuan resmi')
        ->assertSee('Prestasi eksternal')->assertSee('Persyaratan &amp; pengajuan', false)->assertSee('Informasi layanan')->assertDontSee('HIDDEN-');
    $dom = divisionDocument($response->getContent());
    $link = $dom->query('//section[@id="division-services"]//a[@target="_blank"]')->item(0);
    expect($link->getAttribute('href'))->toBe($external->external_url)
        ->and($link->getAttribute('rel'))->toBe('noopener noreferrer')
        ->and($link->textContent)->toContain('Isi Formulir Prestasi')
        ->and($service->fresh()->getAttributes())->toEqual($before);
    $response->assertSee(route('public.service', $unready->slug), false);
});

test('PMB preview bounds real active organizations and never places them on other divisions', function () {
    Ormawa::factory()->count(8)->create(['is_active' => true]);
    Ormawa::factory()->create(['is_active' => false, 'name' => 'HIDDEN-ORMAWA']);
    $first = Ormawa::active()->ordered()->firstOrFail();
    $first->update(['logo' => Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image('logo.png'), 'logo.png'), 'logo_alt' => 'Logo asli', 'description' => 'Deskripsi organisasi dari CMS']);
    $response = $this->get(route('public.division', 'penalaran-minat-dan-bakat'))->assertOk()->assertSee('Deskripsi organisasi dari CMS')->assertDontSee('HIDDEN-ORMAWA');
    $dom = divisionDocument($response->getContent());
    expect($dom->query('//article[@class="division-organization-card"]')->length)->toBe(6)
        ->and($dom->query('//section[@id="division-organizations"]//a[@href="'.route('public.ormawas').'"]')->length)->toBe(1)
        ->and($dom->query('//section[@id="division-organizations"]//img[@alt="Logo asli"]')->length)->toBe(1);
    foreach (['kewirausahaan-dan-inkubator-bisnis', 'konseling-dan-alumni'] as $slug) {
        $this->get(route('public.division', $slug))->assertOk()->assertDontSee('id="division-organizations"', false)->assertDontSee($first->name);
    }
    $this->get(route('public.ormawas'))->assertOk()->assertSee($first->name);
});

test('contextual news and upcoming agendas exclude other divisions unpublished internal past and deleted records', function () {
    $division = Division::where('code', 'PMB')->firstOrFail();
    $foreign = Division::where('code', 'KAL')->firstOrFail();
    $category = PostCategory::create(['name' => 'Kabar', 'slug' => 'kabar']);
    foreach (['Berita tepat' => [$division->id, 'PUBLISHED', now()->subDay()], 'HIDDEN-FOREIGN' => [$foreign->id, 'PUBLISHED', now()->subDay()], 'HIDDEN-DRAFT' => [$division->id, 'DRAFT', now()->subDay()], 'HIDDEN-FUTURE' => [$division->id, 'PUBLISHED', now()->addDay()]] as $title => [$id, $status, $at]) {
        Post::create(['category_id' => $category->id, 'division_id' => $id, 'title' => $title, 'slug' => str($title)->slug(), 'content' => 'Isi', 'status' => $status, 'published_at' => $at]);
    }
    foreach (['Agenda tepat' => [$division->id, 'PUBLIC', true, now()->addDay()], 'HIDDEN-FOREIGN-AGENDA' => [$foreign->id, 'PUBLIC', true, now()->addDay()], 'HIDDEN-INTERNAL' => [$division->id, 'INTERNAL', true, now()->addDay()], 'HIDDEN-INACTIVE-AGENDA' => [$division->id, 'PUBLIC', false, now()->addDay()], 'HIDDEN-PAST' => [$division->id, 'PUBLIC', true, now()->subDay()]] as $title => [$id, $visibility, $active, $at]) {
        Agenda::factory()->create(['title' => $title, 'division_id' => $id, 'visibility' => $visibility, 'is_active' => $active, 'start_at' => $at]);
    }
    $deleted = Agenda::factory()->create(['title' => 'HIDDEN-DELETED', 'division_id' => $division->id]);
    $deleted->delete();
    $this->get(route('public.division', $division->slug))->assertOk()->assertSee('Berita tepat')->assertSee('Agenda tepat')->assertDontSee('HIDDEN-')
        ->assertSee(route('public.agendas'), false)->assertSee('WIB');
});

test('administrator manages division hero through existing private CMS storage and preserves old bytes', function () {
    $division = Division::where('code', 'PMB')->firstOrFail();
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->get(route('public-content.edit', ['divisions', $division->id]))->assertOk()->assertSee('name="hero_image"', false)->assertSee('Data struktur (referensi)');
    $this->put(route('public-content.update', ['divisions', $division->id]), ['description' => 'Profil resmi', 'hero_image' => UploadedFile::fake()->image('pmb.jpg', 1200, 900), 'hero_alt' => 'Kegiatan resmi PMB'])->assertSessionHasNoErrors()->assertRedirect();
    $path = $division->fresh()->hero_image;
    Storage::disk('public_media')->assertExists($path);
    expect($path)->toMatch('#^media/[a-f0-9]{40}\.jpg$#')
        ->and(app(PublicMedia::class)->recoverable())->not->toContain($path);
    $response = $this->get(route('public.division', $division->slug))->assertOk()->assertSee('Kegiatan resmi PMB')->assertDontSee($path);
    $dom = divisionDocument($response->getContent());
    $image = $dom->query('//div[contains(@class,"division-media-hero")]//img')->item(0);
    expect($image->getAttribute('loading'))->toBe('eager')->and($image->getAttribute('fetchpriority'))->toBe('high');
    $this->get(route('public.image', ['division', $division->slug]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->put(route('public-content.update', ['divisions', $division->id]), ['duties' => 'Tugas diperbarui'])->assertSessionHasNoErrors();
    expect($division->fresh()->hero_image)->toBe($path);
    $this->put(route('public-content.update', ['divisions', $division->id]), ['remove_hero_image' => 1])->assertSessionHasNoErrors();
    expect($division->fresh()->hero_image)->toBeNull();
    Storage::disk('public_media')->assertExists($path);
    $this->get(route('public.image', ['division', $division->slug]))->assertNotFound();
    expect(AuditLog::where('event', 'PUBLIC_CONTENT_SAVED')->where('subject_type', 'Division')->where('subject_id', $division->id)->count())->toBe(3);
});

test('division hero CMS rejects invalid images missing alt raw paths and oversized uploads', function (string $scenario) {
    $division = Division::where('code', 'PMB')->firstOrFail();
    $this->actingAs(User::factory()->create()->assignRole('super_admin'));
    $data = match ($scenario) {
        'missing-alt' => ['hero_image' => UploadedFile::fake()->image('valid.png')],
        'oversized' => ['hero_image' => UploadedFile::fake()->image('large.png')->size(4097), 'hero_alt' => 'Foto'],
        'raw-path' => ['hero_image' => 'media/arbitrary.png', 'hero_alt' => 'Foto'],
        default => ['hero_image' => UploadedFile::fake()->createWithContent('fake.png', '<svg onload="alert(1)"></svg>'), 'hero_alt' => 'Foto'],
    };
    $this->put(route('public-content.update', ['divisions', $division->id]), $data)->assertSessionHasErrors($scenario === 'missing-alt' ? 'hero_alt' : 'hero_image');
    expect($division->fresh()->hero_image)->toBeNull()->and(Storage::disk('public_media')->allFiles())->toBe([]);
})->with(['missing-alt', 'oversized', 'raw-path', 'mismatch']);

test('nonadministrators cannot manage division or manager photos even with a directly granted capability', function (string $role) {
    $division = Division::where('code', 'PMB')->firstOrFail();
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? $division->id : null])->assignRole($role)->givePermissionTo('manage-settings');
    $this->actingAs($actor)->get(route('public-content.edit', ['divisions', $division->id]))->assertForbidden();
    $this->put(route('public-content.update', ['divisions', $division->id]), ['hero_image' => UploadedFile::fake()->image('denied.png'), 'hero_alt' => 'Foto'])->assertForbidden();
    $manager = OrganizationMember::where('division_id', $division->id)->firstOrFail();
    $this->put(route('public-content.update', ['organization', $manager->id]), ['name' => 'Unauthorized'])->assertForbidden();
    expect($division->fresh()->hero_image)->toBeNull();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('public division renders escape CMS text and leave business and identity records untouched', function () {
    $division = Division::where('code', 'PMB')->firstOrFail();
    $division->update(['duties' => '<script>unsafe()</script>']);
    $tables = ['users', 'roles', 'permissions', 'role_has_permissions', 'service_types', 'service_requirements', 'service_workflow_steps', 'submissions', 'submission_histories', 'submission_approvals', 'ormawas', 'organization_members', 'audit_logs'];
    $snapshot = fn () => collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->orderByRaw('1')->get()->toJson()])->all();
    $before = $snapshot();
    foreach (Division::active()->get() as $record) {
        $this->get(route('public.division', $record->slug))->assertOk();
    }
    $this->get(route('public.division', $division->slug))->assertSee('&lt;script&gt;', false)->assertDontSee('<script>unsafe()', false);
    expect($snapshot())->toBe($before);
});

test('guest and revoked administrators cannot edit photos and inactive division images are not served', function () {
    $division = Division::where('code', 'PMB')->firstOrFail();
    $path = Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image('private.png'), 'private.png');
    $division->update(['hero_image' => $path, 'hero_alt' => 'Foto publik', 'is_active' => false]);
    $this->get(route('public.image', ['division', $division->slug]))->assertNotFound();
    $this->get(route('public-content.edit', ['divisions', $division->id]))->assertRedirect(route('login'));
    $admin = User::factory()->create()->assignRole('super_admin');
    $admin->roles->first()->revokePermissionTo('manage-settings');
    $this->actingAs($admin)->put(route('public-content.update', ['divisions', $division->id]), ['remove_hero_image' => 1])->assertForbidden();
    expect($division->fresh()->hero_image)->toBe($path);
    Storage::disk('public_media')->assertExists($path);
});
