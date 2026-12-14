<?php

use App\Models\Agenda;
use App\Models\Division;
use App\Models\Ormawa;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PublicSiteSetting;
use App\Models\QuickLink;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\PublicWebsiteSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([DivisionSeeder::class, PublicWebsiteSeeder::class]);
    Storage::fake('public_media');
    $this->travelTo(now()->setDate(2026, 10, 9)->setTime(9, 0));
});

function designDocument(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

function designPhoto(string $name): string
{
    return Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image($name, 600, 400), $name);
}

test('homepage refinement keeps institutional navigation and greeting before public updates', function () {
    $response = $this->get(route('home'))->assertOk()
        ->assertSeeInOrder(['public-utility', 'public-header', 'id="hero-heading"', 'id="greeting-empty-heading"', 'id="news-heading"', 'id="agenda-heading"', 'id="home-achievements-heading"', 'public-footer'], false)
        ->assertSee('Belum ada agenda publik yang akan datang.')
        ->assertSee('Belum ada berita yang dipublikasikan.')
        ->assertDontSee('id="ormawa-heading"', false)
        ->assertSee(route('public.services'), false)
        ->assertSee(route('public.profile', 'tentang-lpka'), false)
        ->assertDontSee('Pengajuan Proposal')->assertDontSee('LPJ Kegiatan')
        ->assertDontSee('SK Kepengurusan')->assertDontSee('Kirim Surat')
        ->assertDontSee('Nama Kepala LPKA')->assertDontSee('Aula UMTAS');

    $dom = designDocument($response->getContent());
    expect($dom->query('//h1')->length)->toBe(1)
        ->and($dom->query('//main[@id="main-content"][@tabindex="-1"]')->length)->toBe(1)
        ->and($dom->query('//a[@href="#main-content"]')->length)->toBe(1)
        ->and($dom->query('//nav[@aria-label="Navigasi utama"]//details/summary')->length)->toBe(4)
        ->and($dom->query('//nav[@aria-label="Navigasi publik mobile"]//details/summary')->length)->toBe(4);
});

test('Design V1 uses the original official logo in header and footer without duplicate text branding', function () {
    $logoPath = public_path('images/branding/lpka-logo.png');
    $before = hash_file('sha256', $logoPath);
    $dimensions = getimagesize($logoPath);
    $response = $this->get(route('home'))->assertOk()->assertSee(asset('images/branding/lpka-logo.png'), false)
        ->assertDontSee('images/brand/lpka-logo.png', false);
    $dom = designDocument($response->getContent());
    foreach (['header', 'footer'] as $section) {
        $logos = $dom->query('//'.$section.'//img[contains(@class,"public-brand-logo")]');
        expect($logos->length)->toBe(1);
        $logo = $logos->item(0);
        expect($logo->getAttribute('src'))->toBe(asset('images/branding/lpka-logo.png'))
            ->and($logo->getAttribute('alt'))->toBe('Logo resmi LPKA')
            ->and((int) $logo->getAttribute('width'))->toBe($dimensions[0])
            ->and((int) $logo->getAttribute('height'))->toBe($dimensions[1]);
    }
    expect($dom->query('//span[contains(@class,"public-brand-wordmark")]')->length)->toBe(0)
        ->and($dom->query('//p[contains(@class,"public-footer-tagline")]')->length)->toBe(0)
        ->and(hash_file('sha256', $logoPath))->toBe($before);
});

test('Design V1 public navigation preserves each account destination', function (string $role) {
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::active()->firstOrFail()->id : null])->assignRole($role);
    $response = $this->actingAs($actor)->get(route('home'))->assertOk()->assertSee(route('dashboard'), false);
    $dom = designDocument($response->getContent());
    foreach (['Navigasi utama', 'Navigasi publik mobile'] as $label) {
        $account = $dom->query('//nav[@aria-label="'.$label.'"]//a[contains(@class,"public-account-link")]')->item(0);
        expect($account->textContent)->toBe('Dashboard')->and($account->getAttribute('href'))->toBe(route('dashboard'));
    }
})->with(['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka']);

test('Design V1 keeps desktop and mobile public destinations and active service indication', function () {
    $response = $this->get(route('public.services'))->assertOk();
    $dom = designDocument($response->getContent());
    foreach (['Navigasi utama', 'Navigasi publik mobile'] as $label) {
        $prefix = '//nav[@aria-label="'.$label.'"]';
        expect($dom->query($prefix.'//details[@data-active]/summary')->item(0)->textContent)->toBe('Layanan');
        foreach (['public.services', 'guest-submissions.tracking', 'public.guide', 'public.faq', 'public.agendas', 'public.news', 'public.questionnaires', 'public.portal', 'public.downloads', 'public.contact', 'login'] as $destination) {
            expect($dom->query($prefix.'//a[@href="'.route($destination).'"]')->length)->toBeGreaterThan(0);
        }
    }
    foreach (['home', 'public.services', 'guest-submissions.tracking', 'public.guide', 'public.faq', 'public.agendas', 'public.news', 'public.ormawas', 'public.questionnaires', 'public.portal', 'public.downloads', 'public.contact', 'login'] as $destination) {
        $this->get(route($destination))->assertOk();
    }
    $this->get(route('public.profile', 'tentang-lpka'))->assertOk();
});

test('Design V1 hero and greeting retain existing CMS editing and authorized media routes', function () {
    $setting = PublicSiteSetting::where('key', 'institution')->firstOrFail();
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->put(route('public-content.update', ['settings', $setting->id]), [
        'institution_name' => $setting->institution_name,
        'hero_title' => 'Pembinaan mahasiswa dari CMS',
        'short_description' => 'Deskripsi resmi dari CMS.',
        'hero_image' => UploadedFile::fake()->image('campus.jpg'),
        'hero_alt' => 'Dokumentasi resmi mahasiswa',
        'greeting_name' => 'Pejabat yang dikonfigurasi',
        'greeting_position' => 'Kepala LPKA UMTAS',
        'greeting_content' => "Sambutan resmi dari CMS.\n<script>privateScript()</script>",
        'greeting_photo' => UploadedFile::fake()->image('head.jpg'),
        'greeting_photo_alt' => 'Potret resmi pejabat',
        'greeting_is_active' => true,
    ])->assertRedirect();
    $response = $this->get(route('home'))->assertOk()->assertSee('Pembinaan mahasiswa dari CMS')
        ->assertSee('Deskripsi resmi dari CMS.')->assertSee('Pejabat yang dikonfigurasi')
        ->assertSee('alt="Dokumentasi resmi mahasiswa"', false)->assertSee('alt="Potret resmi pejabat"', false)
        ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>privateScript()', false);
    $dom = designDocument($response->getContent());
    $hero = $dom->query('//img[contains(@class,"home-hero-photo")]')->item(0);
    expect($hero->getAttribute('fetchpriority'))->toBe('high')->and($hero->hasAttribute('loading'))->toBeFalse();
    expect($dom->query('//a[contains(@class,"home-greeting-readmore")]')->item(0)->getAttribute('href'))->toBe(route('public.greeting'));
    $this->get(route('public.greeting'))->assertOk()->assertSee('Sambutan resmi dari CMS.')->assertDontSee('<script>privateScript()', false);
    $this->get(route('public.image', ['hero', 'institution']))->assertOk();
    $this->get(route('public.image', ['greeting', 'institution']))->assertOk();
    $response->assertDontSee($setting->fresh()->hero_image)->assertDontSee($setting->fresh()->greeting_photo);
});

test('Design V1 missing photos and unpublished greetings never produce broken image URLs or leak dormant content', function () {
    $setting = PublicSiteSetting::where('key', 'institution')->firstOrFail();
    $setting->update(['hero_title' => ' ', 'short_description' => ' ', 'hero_image' => 'media/missing.jpg',
        'greeting_name' => 'DORMANT-NAME', 'greeting_position' => 'DORMANT-POSITION',
        'greeting_content' => 'DORMANT-CONTENT', 'greeting_photo' => 'media/missing-head.png',
        'greeting_photo_alt' => 'DORMANT-ALT', 'greeting_is_active' => false]);
    $response = $this->get(route('home'))->assertOk()->assertSee('Bersama Mengembangkan Potensi Mahasiswa')
        ->assertSee('Layanan pengajuan, pembinaan kemahasiswaan')
        ->assertSee('home-hero-fallback', false)->assertDontSee('DORMANT-')
        ->assertDontSee('/gambar/hero/', false)->assertDontSee('home-greeting-photo', false);
    $dom = designDocument($response->getContent());
    expect($dom->query('//img[contains(@class,"home-hero-photo")]')->length)->toBe(0);
    $setting->update(['greeting_is_active' => true]);
    $this->get(route('home'))->assertOk()->assertSee('DORMANT-CONTENT')->assertDontSee('home-greeting-photo', false);
    $this->get(route('public.image', ['hero', 'institution']))->assertNotFound();
    $this->get(route('public.image', ['greeting', 'institution']))->assertNotFound();
});

test('Design V1 date blocks use WIB and preserve public agenda eligibility and bounded chronology', function () {
    $this->travelTo(now()->utc()->setTime(12, 0));
    $first = Agenda::factory()->create(['title' => 'Agenda lintas tanggal UTC', 'visibility' => 'PUBLIC', 'is_active' => true,
        'start_at' => '2026-10-09 18:00:00', 'location' => 'Lokasi yang dikonfigurasi']);
    for ($i = 1; $i <= 4; $i++) {
        Agenda::factory()->create(['title' => 'Publik urut '.$i, 'visibility' => 'PUBLIC', 'is_active' => true, 'start_at' => now()->utc()->addDays($i)]);
    }
    Agenda::factory()->create(['title' => 'INTERNAL-HIDDEN', 'visibility' => 'INTERNAL', 'is_active' => true]);
    Agenda::factory()->create(['title' => 'INACTIVE-HIDDEN', 'visibility' => 'PUBLIC']);
    Agenda::factory()->create(['title' => 'PAST-HIDDEN', 'visibility' => 'PUBLIC', 'is_active' => true, 'start_at' => now()->subDays(3)]);
    $deleted = Agenda::factory()->create(['title' => 'DELETED-HIDDEN', 'visibility' => 'PUBLIC']);
    $deleted->delete();

    $response = $this->get(route('home'))->assertOk()->assertSeeInOrder(['Agenda lintas tanggal UTC', 'Publik urut 1', 'Publik urut 2', 'Publik urut 3'])
        ->assertSee('10/10/2026 01:00')->assertSee('WIB')->assertSee('Lokasi yang dikonfigurasi')
        ->assertSee(route('public.agenda', $first), false)->assertDontSee('Publik urut 4')->assertDontSee('-HIDDEN');
    $dom = designDocument($response->getContent());
    $date = $dom->query('//time[contains(@class,"home-agenda-date")]/strong')->item(0);
    expect($date->textContent)->toBe('10')->and($response->viewData('agendas'))->toHaveCount(4);
    $this->get(route('public.agenda', $first))->assertOk();
});

test('Design V1 news and organization previews use real eligible images and retain detail destinations', function (int $count) {
    $category = PostCategory::create(['name' => 'Kategori aktual', 'slug' => 'kategori-aktual']);
    $path = designPhoto('news.jpg');
    for ($i = 1; $i <= $count; $i++) {
        Post::create(['category_id' => $category->id, 'title' => 'Berita resmi '.$i, 'slug' => 'berita-resmi-'.$i,
            'content' => 'Isi berita dari CMS', 'status' => 'PUBLISHED', 'published_at' => now()->subMinutes($i),
            'thumbnail' => $path, 'thumbnail_alt' => 'Foto berita '.$i]);
    }
    foreach (['DRAFT', 'PUBLISHED'] as $status) {
        Post::create(['category_id' => $category->id, 'title' => 'HIDDEN-'.$status, 'slug' => 'hidden-'.strtolower($status),
            'content' => 'Tidak terbit', 'status' => $status, 'published_at' => now()->addDay()]);
    }
    $deleted = Post::create(['category_id' => $category->id, 'title' => 'HIDDEN-DELETED', 'slug' => 'hidden-deleted',
        'content' => 'Dihapus', 'status' => 'PUBLISHED', 'published_at' => now()->subDay()]);
    $deleted->delete();
    $ormawa = Ormawa::factory()->create(['name' => 'Organisasi resmi', 'is_active' => true, 'logo' => designPhoto('organization.png'), 'logo_alt' => 'Logo organisasi resmi',
        'instagram_url' => 'https://www.instagram.com/organisasi_resmi/']);
    Ormawa::factory()->create(['name' => 'HIDDEN-ORMAWA']);

    $response = $this->get(route('home'))->assertOk()->assertDontSee('HIDDEN-')->assertSee('Foto berita 1')->assertDontSee('Organisasi resmi');
    $dom = designDocument($response->getContent());
    expect($dom->query('//article[contains(@class,"home-news-item")]')->length)->toBe(min($count, 3))
        ->and($dom->query('//img[contains(@class,"home-news-photo")][@loading="lazy"]')->length)->toBe(min($count, 3))
        ->and($dom->query('//img[contains(@class,"home-organization-logo")][@loading="lazy"]')->length)->toBe(0);
    $this->get(route('public.image', ['post', 'berita-resmi-1']))->assertOk();
    $this->get(route('public.image', ['ormawa', $ormawa->slug]))->assertOk();
    $this->get(route('public.ormawa', $ormawa->slug))->assertOk()->assertSee($ormawa->instagram_url);
    $this->get(route('public.article', 'berita-resmi-1'))->assertOk()->assertSee('Isi berita dari CMS');
})->with([1, 2, 4]);

test('Design V1 footer only uses configured contact and published portal social destinations', function () {
    QuickLink::query()->update(['is_active' => false]);
    $setting = PublicSiteSetting::where('key', 'institution')->firstOrFail();
    $setting->update(['address' => 'Alamat institusi yang dikonfigurasi', 'email' => 'institusi@example.test', 'phone' => 'Nomor kontak konfigurasi', 'office_hours' => 'Jam layanan konfigurasi']);
    QuickLink::create(['name' => 'Instagram resmi konfigurasi', 'url' => 'https://www.instagram.com/lpka_actual/', 'is_active' => true, 'sort_order' => 1]);
    QuickLink::create(['name' => 'Portal institusi', 'url' => 'https://portal.example.test/', 'is_active' => true, 'sort_order' => 2]);
    QuickLink::create(['name' => 'INACTIVE-SOCIAL', 'url' => 'https://youtube.com/hidden', 'is_active' => false]);
    QuickLink::create(['name' => 'INVALID-SOCIAL', 'url' => 'javascript:alert(1)', 'is_active' => true]);
    QuickLink::create(['name' => 'Not a social host', 'url' => 'https://instagram.com.example.test/', 'is_active' => true, 'sort_order' => 3]);
    $response = $this->get(route('public.contact'))->assertOk()
        ->assertSee('Alamat institusi yang dikonfigurasi')->assertSee('institusi@example.test')
        ->assertSee('Nomor kontak konfigurasi')->assertSee('Jam layanan konfigurasi')
        ->assertSee('Instagram resmi konfigurasi')->assertDontSee('INACTIVE-SOCIAL')->assertDontSee('INVALID-SOCIAL')
        ->assertSee('rel="noopener noreferrer external"', false)->assertDontSee('href="#"', false);
    $dom = designDocument($response->getContent());
    $socials = $dom->query('//ul[contains(@class,"public-footer-socials")]//a');
    expect($socials->length)->toBe(1)->and($socials->item(0)->getAttribute('href'))->toBe('https://www.instagram.com/lpka_actual/');
});

test('Design V1 homepage performs read-only public queries without changing services workflow content or stored files', function () {
    $service = ServiceType::factory()->create(['is_confidential' => true]);
    $service->workflowSteps()->create(['step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Verifikasi asli', 'is_required' => true]);
    Submission::factory()->guest()->create(['service_type_id' => $service->id, 'title' => 'PRIVATE-SUBMISSION']);
    Storage::disk('public_media')->put('media/retained.jpg', 'retained bytes');
    $tables = ['public_site_settings', 'service_types', 'service_requirements', 'service_workflow_steps', 'submissions', 'submission_histories', 'submission_approvals', 'users', 'roles', 'permissions', 'role_has_permissions', 'ormawas', 'posts', 'agendas', 'audit_logs'];
    $snapshot = fn () => collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->orderByRaw('1')->get()->toJson()])->all();
    $before = $snapshot();
    $this->get(route('home'))->assertOk()->assertDontSee('PRIVATE-SUBMISSION')->assertDontSee('dashboard/reports/archive')->assertDontSee('dashboard/penugasan');
    expect($snapshot())->toBe($before)->and(Storage::disk('public_media')->get('media/retained.jpg'))->toBe('retained bytes');
});
