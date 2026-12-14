<?php

use App\Models\Agenda;
use App\Models\Ormawa;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PublicSiteSetting;
use App\Models\ServiceType;
use App\Services\PublicWebsite\HomepageCalendar;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\PublicWebsiteSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([DivisionSeeder::class, PublicWebsiteSeeder::class]);
    Storage::fake('public_media');
    $this->travelTo(now('UTC')->setDate(2028, 2, 27)->setTime(12, 0));
});

test('focused homepage puts the greeting after the hero and omits the quick access strip', function () {
    $service = ServiceType::factory()->create(['name' => 'Catalogue only service']);
    $ormawa = Ormawa::factory()->create(['name' => 'Directory only organization', 'is_active' => true]);
    $response = $this->get(route('home'))->assertOk()->assertSeeInOrder(['id="hero-heading"', 'greeting-empty-heading', 'id="news-heading"', 'id="agenda-heading"', 'id="home-achievements-heading"'], false)
        ->assertDontSee('home-quick-access')->assertDontSee('Akses cepat mahasiswa')->assertDontSee('Katalog dan formulir layanan')
        ->assertDontSee('Catalogue only service')->assertDontSee('Directory only organization')->assertDontSee('home-overview')->assertDontSee('home-division-grid')->assertDontSee('home-highlights-grid');
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $dom = new DOMXPath($document);
    expect($dom->query('//div[contains(@class,"home-focused")]//section')->length)->toBe(5);
    foreach (['public.services', 'public.faq', 'public.contact'] as $route) {
        $this->get(route($route))->assertOk();
    }
    $this->get(route('public.service', $service->slug))->assertOk();
    $this->get(route('public.ormawa', $ormawa->slug))->assertOk();
});

test('greeting is a short excerpt with an authorized-by-publication full inner page and no hidden full body', function () {
    $setting = PublicSiteSetting::where('key', 'institution')->sole();
    $photo = Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image('head.jpg'), 'head.jpg');
    $body = str_repeat('Sambutan resmi mahasiswa dan alumni. ', 20).'PENUTUP-SAMBUTAN <script>unsafe()</script>';
    $setting->update(['greeting_name' => 'Nama resmi Kepala', 'greeting_position' => 'Kepala LPKA', 'greeting_content' => $body, 'greeting_is_active' => true, 'greeting_photo' => $photo, 'greeting_photo_alt' => 'Foto resmi']);
    $response = $this->get(route('home'))->assertOk()->assertSee('Nama resmi Kepala')->assertSee('Foto resmi')->assertSee(route('public.greeting'), false)->assertSee('Baca Selengkapnya')
        ->assertDontSee('PENUTUP-SAMBUTAN')->assertDontSee('home-greeting-full');
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $dom = new DOMXPath($document);
    $prefix = '//section[contains(@class,"home-greeting--with-photo")]';
    expect($dom->query($prefix.'/figure[contains(@class,"home-greeting-portrait")]/img')->length)->toBe(1)
        ->and($dom->query($prefix.'/div[contains(@class,"home-greeting-body")]//h2')->length)->toBe(1)
        ->and($dom->query($prefix.'/div[contains(@class,"home-greeting-body")]//p[contains(@class,"home-greeting-name")]')->item(0)->textContent)->toBe('Nama resmi Kepala')
        ->and($dom->query($prefix.'//figure//p')->length)->toBe(0);
    $this->get(route('public.greeting'))->assertOk()->assertSee('PENUTUP-SAMBUTAN')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>unsafe()', false)->assertSee(route('home'), false);
    $setting->update(['greeting_is_active' => false]);
    $this->get(route('public.greeting'))->assertNotFound();
    $this->get(route('home'))->assertOk()->assertDontSee('Nama resmi Kepala')->assertDontSee(route('public.greeting'), false);
});

test('published greeting without a usable photograph keeps a text layout and original escaped CMS identity', function () {
    $setting = PublicSiteSetting::where('key', 'institution')->sole();
    $setting->update(['greeting_name' => str_repeat('Nama Pejabat ', 10).'<script>bad()</script>', 'greeting_position' => 'Kepala LPKA UMTAS', 'greeting_content' => 'Sambutan resmi yang dipublikasikan.', 'greeting_is_active' => true, 'greeting_photo' => 'media/missing.jpg', 'greeting_photo_alt' => 'Foto resmi Kepala']);
    $before = $setting->fresh()->getAttributes();
    $this->get(route('home'))->assertOk()->assertSee('home-greeting--text')->assertSee('Nama Pejabat')->assertSee('&lt;script&gt;bad()&lt;/script&gt;', false)
        ->assertDontSee('<script>bad()</script>', false)->assertDontSee('home-greeting-portrait')->assertDontSee('/gambar/greeting/', false)->assertSee('Sambutan resmi yang dipublikasikan.');
    expect($setting->fresh()->getAttributes())->toBe($before);
});

test('homepage achievement teaser does not query or project rankings while retaining the existing public destination', function () {
    DB::enableQueryLog();
    DB::flushQueryLog();
    $response = $this->get(route('home'))->assertOk()->assertSee('Lihat Prestasi Mahasiswa')->assertDontSee('public-achievement-podium')->assertDontSee('name="academic_year_id"', false)->assertDontSee('Semester Ganjil');
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    expect($response->viewData('publicAchievements'))->toBe(['visible' => true]);
    foreach ($queries as $query) {
        expect(strtolower($query['query']))->not->toContain('rank()', 'achievement_scores', 'achievement_participants');
    }
});

test('news previews include only three published real thumbnails dates and escaped summaries with deterministic ties', function () {
    $category = PostCategory::create(['name' => 'Kampus', 'slug' => 'kampus-uji']);
    $photo = Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image('news.png'), 'news.png');
    foreach (range(1, 4) as $number) {
        Post::create(['category_id' => $category->id, 'title' => 'Kabar '.$number, 'slug' => 'kabar-'.$number, 'content' => 'Isi lengkap berita', 'excerpt' => 'Ringkasan '.$number.' <script>bad()</script>', 'thumbnail' => $photo, 'thumbnail_alt' => 'Foto kabar '.$number, 'status' => 'PUBLISHED', 'published_at' => now()->subDay()]);
    }
    Post::create(['category_id' => $category->id, 'title' => 'PRIVATE-DRAFT', 'slug' => 'private-draft', 'content' => 'PRIVATE-CONTENT', 'status' => 'DRAFT']);
    $this->get(route('home'))->assertOk()->assertSeeInOrder(['Kabar 4', 'Kabar 3', 'Kabar 2'])->assertDontSee('Kabar 1')->assertDontSee('PRIVATE-')
        ->assertSee('Foto kabar 4')->assertSee('Ringkasan 4')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>bad()', false)->assertSee('Lihat semua berita');
});

test('mini calendar aligns leap month days uses WIB and excludes the exclusive midnight end', function () {
    $agenda = Agenda::factory()->create(['visibility' => 'PUBLIC', 'is_active' => true, 'start_at' => '2028-02-27 18:00:00', 'end_at' => '2028-02-28 17:00:00']);
    $calendar = app(HomepageCalendar::class)->present(collect([$agenda]));
    $cells = collect($calendar['weeks'])->flatten(1)->filter()->keyBy('date');
    expect($calendar['month']->format('Y-m'))->toBe('2028-02')->and($cells)->toHaveCount(29)
        ->and($cells['2028-02-28']['count'])->toBe(1)->and($cells['2028-02-29']['count'])->toBe(0)
        ->and($cells['2028-02-27']['today'])->toBeTrue();
    $this->get(route('home'))->assertOk()->assertSee('2028-02-28, 1 agenda terdekat')->assertSee('home-mini-calendar');
    $this->get(route('public.agendas', ['year' => 2028, 'month' => 2, 'date' => '2028-02-28']))->assertOk()->assertSee($agenda->title);
});

test('mini calendar can show the next event month and private inactive or deleted events never affect markers', function () {
    $event = Agenda::factory()->create(['title' => 'Agenda bulan depan', 'visibility' => 'PUBLIC', 'is_active' => true, 'start_at' => '2028-03-04 03:00:00', 'end_at' => null]);
    Agenda::factory()->create(['title' => 'PRIVATE-EVENT', 'visibility' => 'INTERNAL', 'is_active' => true, 'start_at' => '2028-02-28 03:00:00']);
    Agenda::factory()->create(['title' => 'INACTIVE-EVENT', 'visibility' => 'PUBLIC', 'is_active' => false, 'start_at' => '2028-02-28 03:00:00']);
    $this->get(route('home'))->assertOk()->assertSee('Maret 2028')->assertSee('2028-03-04, 1 agenda terdekat')->assertSee($event->title)->assertDontSee('PRIVATE-EVENT')->assertDontSee('INACTIVE-EVENT');
    $event->update(['is_active' => false]);
    $event->delete();
    $this->get(route('home'))->assertOk()->assertSee('Februari 2028')->assertSee('Belum ada agenda publik yang akan datang.')->assertDontSee('has-event');
});
