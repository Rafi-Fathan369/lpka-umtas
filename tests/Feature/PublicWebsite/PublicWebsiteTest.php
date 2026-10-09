<?php

use App\Models\Division;
use App\Models\Download;
use App\Models\Faq;
use App\Models\OrganizationMember;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PublicSiteSetting;
use App\Models\QuickLink;
use App\Models\ReportArchive;
use App\Models\ReportType;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\PublicWebsiteSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function publicPost(array $attributes = []): Post
{
    $category = PostCategory::firstOrCreate(['slug' => 'kegiatan'], ['name' => 'Kegiatan']);

    return Post::create($attributes + ['category_id' => $category->getKey(), 'title' => 'Kegiatan mahasiswa', 'slug' => fake()->unique()->slug(), 'excerpt' => 'Informasi kegiatan kampus.', 'content' => 'Isi kegiatan resmi.', 'status' => 'PUBLISHED', 'published_at' => now()->subMinute()]);
}

function publicDownload(array $attributes = []): Download
{
    return Download::create($attributes + ['title' => 'Panduan publik', 'slug' => fake()->unique()->slug(), 'original_name' => 'panduan.pdf', 'stored_name' => 'panduan.pdf', 'file_path' => 'downloads/panduan.pdf', 'mime_type' => 'application/pdf', 'file_size' => 100, 'is_active' => true, 'published_at' => now()->subMinute()]);
}

function publicAdmin(): User
{
    return User::factory()->create()->assignRole('super_admin');
}

beforeEach(function () {
    $this->seed([DivisionSeeder::class, PublicWebsiteSeeder::class]);
    Storage::fake('public_downloads');
    Storage::fake('public_media');
});

test('homepage has the complete accessible institutional navigation and no internal archive link', function () {
    $response = $this->get(route('home'))->assertOk();
    foreach (['Beranda', 'Profil', 'Tentang LPKA', 'Visi &amp; Misi', 'Struktur Organisasi', 'Tugas &amp; Fungsi', 'Bagian', 'Layanan', 'Ajukan Layanan', 'Cek Status', 'Panduan', 'FAQ', 'Berita', 'Kuesioner', 'Portal', 'Unduhan', 'Kontak', 'Login'] as $label) {
        $response->assertSee($label, false);
    }
    $response->assertSee('lang="id"', false)->assertSee('Lewati navigasi')->assertSee('aria-label="Navigasi utama"', false)
        ->assertSee('aria-label="Navigasi publik mobile"', false)->assertSee('meta name="description"', false)->assertSee('rel="canonical"', false)
        ->assertSee('home-hero-fallback', false)->assertDontSee('home-hero-photo', false)->assertDontSee('Arsip Laporan')->assertDontSee('glassmorphism');
    foreach (Division::active()->get() as $division) {
        $response->assertSee($division->name);
    }
});

test('every phase six public page works without authentication', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/', '/profil/tentang-lpka', '/profil/visi-misi', '/profil/struktur-organisasi', '/profil/tugas-fungsi', '/layanan', '/layanan/panduan', '/layanan/faq', '/berita', '/portal', '/unduhan', '/kontak', '/kuesioner', '/pengajuan/cek-status']);

test('active services and their ordered requirements appear without inactive service leakage', function () {
    $active = ServiceType::factory()->create(['name' => 'Layanan aktif publik', 'allow_guest' => true]);
    $active->workflowSteps()->create(['step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Verifikasi', 'is_required' => true]);
    $inactive = ServiceType::factory()->create(['name' => 'Layanan tidak aktif publik', 'is_active' => false]);
    $blockedDivision = Division::factory()->create(['is_active' => false]);
    $blocked = ServiceType::factory()->create(['division_id' => $blockedDivision->id, 'name' => 'Layanan bagian nonaktif']);
    $active->requirements()->create(['name' => 'Dokumen kedua', 'document_code' => 'B', 'sort_order' => 2, 'allowed_extensions' => ['pdf'], 'max_size_mb' => 10, 'is_required' => false]);
    $active->requirements()->create(['name' => 'Dokumen pertama', 'document_code' => 'A', 'sort_order' => 1, 'allowed_extensions' => ['pdf'], 'max_size_mb' => 10, 'is_required' => true]);
    $this->get(route('public.services'))->assertOk()->assertSee($active->name)->assertDontSee($inactive->name)->assertDontSee($blocked->name);
    $this->get(route('home'))->assertOk()->assertDontSee($active->name)->assertDontSee($inactive->name)->assertDontSee($blocked->name)
        ->assertSee(route('public.services'), false);
    $this->get(route('public.service', $active->slug))->assertOk()->assertSeeInOrder(['Dokumen pertama', 'Dokumen kedua'])->assertSee('Wajib')->assertSee('Opsional')->assertSee('Ajukan sebagai tamu')
        ->assertSee(route('guest-submissions.create', ['service_type_id' => $active->id]), false);
    $this->get(route('public.service', $inactive->slug))->assertNotFound();
    $this->get(route('public.service', $blocked->slug))->assertNotFound();
});

test('authenticated mahasiswa service calls to action reuse the existing submission flow', function () {
    $service = ServiceType::factory()->create(['allow_guest' => true]);
    $service->workflowSteps()->create(['step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Verifikasi', 'is_required' => true]);
    $student = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($student)->get(route('public.service', $service->slug))->assertOk()->assertSee('Ajukan sebagai mahasiswa')
        ->assertSee(route('submissions.create', ['service_type_id' => $service->id]), false)->assertDontSee('Ajukan sebagai tamu');
});

test('division detail uses existing master data and only related active services and published news', function () {
    $division = Division::where('code', 'PMB')->firstOrFail();
    $division->update(['description' => 'Deskripsi bagian resmi', 'duties' => 'Tugas bagian resmi']);
    $service = ServiceType::factory()->create(['division_id' => $division->id]);
    $other = ServiceType::factory()->create(['name' => 'Layanan bagian lain']);
    $post = publicPost(['division_id' => $division->id, 'title' => 'Berita bagian terkait']);
    publicPost(['division_id' => $division->id, 'status' => 'DRAFT', 'title' => 'Draf bagian']);
    publicPost(['title' => 'Berita bagian lain']);
    $this->get(route('public.division', $division->slug))->assertOk()->assertSee($division->name)->assertSee('Deskripsi bagian resmi')->assertSee('Tugas bagian resmi')->assertSee($service->name)->assertSee($post->getAttribute('title'))->assertDontSee($other->name)->assertDontSee('Draf bagian')->assertDontSee('Berita bagian lain');
    $division->update(['is_active' => false]);
    $this->get(route('public.division', $division->slug))->assertNotFound();
    $this->get('/bagian/tidak-ada')->assertNotFound();
});

test('news only publishes records with a reached publication date and hides deleted posts', function () {
    $published = publicPost(['title' => 'Berita resmi terbit']);
    $draft = publicPost(['status' => 'DRAFT', 'title' => 'Berita draf tersembunyi']);
    $future = publicPost(['published_at' => now()->addDay(), 'title' => 'Berita terjadwal tersembunyi']);
    $undated = publicPost(['published_at' => null, 'title' => 'Berita tanpa tanggal']);
    $deleted = publicPost(['title' => 'Berita dihapus']);
    $deleted->delete();
    foreach ([route('home'), route('public.news')] as $url) {
        $this->get($url)->assertOk()->assertSee('Berita resmi terbit')->assertDontSee('Berita draf tersembunyi')->assertDontSee('Berita terjadwal tersembunyi')->assertDontSee('Berita tanpa tanggal')->assertDontSee('Berita dihapus');
    }
    $this->get(route('public.article', $published->getAttribute('slug')))->assertOk()->assertSee('Isi kegiatan resmi.');
    foreach ([$draft, $future, $undated, $deleted] as $post) {
        $this->get(route('public.article', $post->getAttribute('slug')))->assertNotFound();
    }
    $this->get('/berita/999999')->assertNotFound();
});

test('news category filter excludes other categories and paginates', function () {
    $category = PostCategory::create(['name' => 'Berita kategori khusus', 'slug' => 'khusus']);
    publicPost(['category_id' => $category->getKey(), 'title' => 'Berita khusus']);
    publicPost(['title' => 'Berita umum terpisah']);
    $this->get(route('public.news', ['kategori' => 'khusus']))->assertOk()->assertSee('Berita khusus')->assertDontSee('Berita umum terpisah')->assertViewHas('posts', fn ($rows) => $rows->total() === 1);
    $this->get(route('public.news', ['kategori' => ['khusus']]))->assertNotFound();
});

test('quick links are active ordered and have safe external attributes', function () {
    QuickLink::create(['name' => 'Portal kedua', 'url' => 'https://example.test/second', 'is_active' => true, 'sort_order' => 2]);
    QuickLink::create(['name' => 'Portal pertama', 'url' => 'https://example.test/first', 'is_active' => true, 'sort_order' => 1]);
    QuickLink::create(['name' => 'Portal nonaktif', 'url' => 'https://example.test/hidden', 'is_active' => false]);
    QuickLink::create(['name' => 'Portal berbahaya', 'url' => 'javascript:alert(1)', 'is_active' => true]);
    $this->get(route('public.portal'))->assertOk()->assertSeeInOrder(['Portal pertama', 'Portal kedua'])->assertDontSee('Portal nonaktif')->assertDontSee('Portal berbahaya')->assertSee('target="_blank"', false)->assertSee('rel="noopener noreferrer external"', false);
});

test('public downloads require active reached publications and use an isolated file disk', function () {
    $published = publicDownload();
    $inactive = publicDownload(['title' => 'Dokumen nonaktif', 'is_active' => false]);
    $future = publicDownload(['title' => 'Dokumen mendatang', 'published_at' => now()->addDay()]);
    $undated = publicDownload(['title' => 'Dokumen tanpa tanggal', 'published_at' => null]);
    Storage::disk('public_downloads')->put('downloads/panduan.pdf', 'public pdf bytes');
    $this->get(route('public.downloads'))->assertOk()->assertSee($published->getAttribute('title'))->assertDontSee('Dokumen nonaktif')->assertDontSee('Dokumen mendatang')->assertDontSee('Dokumen tanpa tanggal');
    $this->get(route('public.download', $published->getAttribute('slug')))->assertOk()->assertDownload('panduan.pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
    foreach ([$inactive, $future, $undated] as $record) {
        $this->get(route('public.download', $record->getAttribute('slug')))->assertNotFound();
    }
    $private = publicDownload(['file_path' => '../private/submissions/secret.pdf']);
    $this->get(route('public.download', $private->getAttribute('slug')))->assertNotFound();
    $crossDomain = publicDownload(['file_path' => 'submissions/secret.pdf']);
    $this->get(route('public.download', $crossDomain->getAttribute('slug')))->assertNotFound();
});

test('public website cannot expose submissions files internal comments or report archives', function () {
    $service = ServiceType::factory()->create(['is_confidential' => true]);
    $secret = Submission::factory()->guest()->create(['service_type_id' => $service->id, 'title' => 'Judul sensitif konseling', 'description' => 'Isi sensitif konseling']);
    $secret->comments()->create(['visibility' => 'INTERNAL', 'body' => 'Catatan internal rahasia']);
    $type = ReportType::create(['code' => 'PUBLIC_BOUNDARY', 'name' => 'Laporan internal', 'is_active' => true]);
    $archive = ReportArchive::create(['report_type_id' => $type->id, 'title' => 'Arsip internal rahasia', 'year' => 2026, 'reporting_period_type' => 'ANNUAL', 'is_active' => true]);
    DB::enableQueryLog();
    foreach ([route('home'), route('public.services'), route('public.service', $service->slug), route('public.downloads'), route('public.news')] as $url) {
        $this->get($url)->assertOk()->assertDontSee('Judul sensitif konseling')->assertDontSee('Isi sensitif konseling')->assertDontSee('Catatan internal rahasia')->assertDontSee($secret->tracking_code)->assertDontSee('Arsip internal rahasia');
    }
    $queries = array_column(DB::getQueryLog(), 'query');
    DB::disableQueryLog();
    expect(implode(' ', $queries))->not->toContain('from `submissions`')->not->toContain('report_archives');
    $this->get('/arsip-laporan')->assertNotFound();
    $this->get('/storage/submissions/secret.pdf')->assertForbidden();
    $this->get(route('report-archives.show', $archive))->assertRedirect(route('login'));
});

test('public tracking navigation preserves identity verification and confidential redaction', function () {
    $service = ServiceType::factory()->create(['is_confidential' => true]);
    $submission = Submission::factory()->guest()->create(['service_type_id' => $service->id, 'title' => 'Isi konseling tersembunyi']);
    $this->get(route('home'))->assertSee(route('guest-submissions.tracking'), false);
    $this->post(route('guest-submissions.track'), ['tracking_code' => $submission->tracking_code])->assertSessionHasErrors();
    $this->post(route('guest-submissions.track'), ['tracking_code' => $submission->tracking_code, 'email' => 'wrong@example.test'])->assertSessionHasErrors('tracking_code');
    $this->post(route('guest-submissions.track'), ['tracking_code' => $submission->tracking_code, 'email' => $submission->getAttribute('guest_email')])->assertOk()->assertDontSee($submission->title)->assertDontSee($service->name);
});

test('profile faq organization and contact content are maintainable escaped and active only', function () {
    $page = Page::where('slug', 'tentang-lpka')->firstOrFail();
    $page->update(['content' => '<script>alert("bad")</script> Teks resmi', 'meta_description' => 'Deskripsi profil resmi']);
    $this->get(route('public.profile', 'tentang-lpka'))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert', false)->assertSee('Deskripsi profil resmi');
    $page->update(['is_active' => false]);
    $this->get(route('public.profile', 'tentang-lpka'))->assertNotFound();
    Faq::create(['question' => 'Pertanyaan nonaktif', 'answer' => 'Tidak tampil', 'is_active' => false]);
    $this->get(route('public.faq'))->assertDontSee('Pertanyaan nonaktif');
    OrganizationMember::create(['position' => 'Jabatan nonaktif', 'name' => 'Nama nonaktif', 'is_active' => false]);
    $before = OrganizationMember::orderBy('id')->get()->toArray();
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertSee('Gambar struktur organisasi resmi belum tersedia.')
        ->assertDontSee('Wakil Rektor III')->assertDontSee('Kepala Bagian PMB')->assertDontSee('Nama nonaktif');
    expect(OrganizationMember::orderBy('id')->get()->toArray())->toBe($before);
    PublicSiteSetting::where('key', 'institution')->firstOrFail()->update(['email' => 'kontak@example.test', 'address' => 'Alamat resmi konfigurasi']);
    $this->get(route('public.contact'))->assertOk()->assertSee('kontak@example.test')->assertSee('Alamat resmi konfigurasi')->assertDontSee('<form', false);
});

test('all internal application entry points remain protected for guests', function () {
    foreach ([route('dashboard'), route('workflow.queue'), route('services.index'), route('notifications.index'), route('submissions.index'), route('public-content.index', 'news')] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
});

test('only authorized super admin can manage public content even with direct permissions', function (string $role) {
    $division = $role === 'kepala_bagian' ? Division::active()->firstOrFail()->id : null;
    $user = User::factory()->create(['division_id' => $division])->assignRole($role)->givePermissionTo('manage-news');
    $this->actingAs($user)->get(route('public-content.index', 'news'))->assertForbidden();
    $this->post(route('public-content.store', 'news'), [])->assertForbidden();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('super admin management applies existing section permissions and shows all editor forms', function () {
    $admin = publicAdmin();
    $this->actingAs($admin);
    foreach (['pages', 'organization', 'faqs', 'news', 'categories', 'links', 'downloads', 'settings', 'divisions'] as $section) {
        $this->get(route('public-content.index', $section))->assertOk();
    }
    foreach (['organization', 'faqs', 'news', 'categories', 'links', 'downloads'] as $section) {
        $this->get(route('public-content.create', $section))->assertOk();
    }
    $admin->roles()->firstOrFail()->revokePermissionTo('manage-news');
    $this->get(route('public-content.index', 'news'))->assertForbidden();
    $this->get(route('public-content.index', 'categories'))->assertForbidden();
    $this->get(route('public-content.index', 'pages'))->assertOk();
});

test('super admin can draft publish unpublish and soft delete news', function () {
    $this->actingAs(publicAdmin());
    $category = PostCategory::firstOrFail();
    $payload = ['title' => 'Berita dikelola admin', 'slug' => 'berita-admin', 'category_id' => $category->getKey(), 'content' => 'Isi berita', 'status' => 'DRAFT'];
    $this->post(route('public-content.store', 'news'), $payload)->assertRedirect();
    $post = Post::where('slug', 'berita-admin')->firstOrFail();
    $this->get(route('public.article', 'berita-admin'))->assertNotFound();
    $this->put(route('public-content.update', ['news', $post->getKey()]), array_replace($payload, ['status' => 'PUBLISHED', 'published_at' => now()->toDateTimeString()]))->assertRedirect();
    $this->get(route('public.article', 'berita-admin'))->assertOk();
    $this->put(route('public-content.update', ['news', $post->getKey()]), $payload)->assertRedirect();
    $this->get(route('public.article', 'berita-admin'))->assertNotFound();
    $this->delete(route('public-content.destroy', ['news', $post->getKey()]))->assertRedirect();
    expect(Post::whereKey($post->getKey())->exists())->toBeFalse()->and(Post::withTrashed()->whereKey($post->getKey())->exists())->toBeTrue();
});

test('content validation rejects duplicate slugs unsafe links and privileged metadata', function () {
    $this->actingAs(publicAdmin());
    $post = publicPost(['slug' => 'unique-news']);
    $this->post(route('public-content.store', 'news'), ['slug' => 'unique-news', 'title' => 'Duplicate', 'category_id' => $post->getAttribute('category_id'), 'content' => 'Body', 'status' => 'DRAFT'])->assertSessionHasErrors('slug');
    $this->post(route('public-content.store', 'links'), ['name' => 'Unsafe', 'url' => 'javascript:alert(1)', 'sort_order' => 1, 'is_active' => 1])->assertSessionHasErrors('url');
    $this->post(route('public-content.store', 'links'), ['name' => 'Empty active URL', 'sort_order' => 1, 'is_active' => 1])->assertSessionHasErrors('url');
    $this->post(route('public-content.store', 'downloads'), ['title' => 'Unsafe file', 'slug' => 'unsafe-file', 'is_active' => 0, 'file_path' => 'submissions/secret.pdf'])->assertSessionHasErrors(['file', 'file_path']);
});

test('public document uploads validate content and are stored separately from submissions', function () {
    $this->actingAs(publicAdmin());
    $payload = ['title' => 'Template diterbitkan', 'slug' => 'template-dokumen', 'is_active' => 1, 'published_at' => now()->toDateTimeString()];
    $this->post(route('public-content.store', 'downloads'), $payload + ['file' => UploadedFile::fake()->createWithContent('fake.pdf', '<svg>fake pdf</svg>')])->assertSessionHasErrors('file');
    $this->post(route('public-content.store', 'downloads'), $payload + ['file' => UploadedFile::fake()->create('besar.pdf', 20481, 'application/pdf')])->assertSessionHasErrors('file');
    $this->post(route('public-content.store', 'downloads'), $payload + ['file' => UploadedFile::fake()->createWithContent('template.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF")])->assertRedirect();
    $download = Download::where('slug', 'template-dokumen')->firstOrFail();
    Storage::disk('public_downloads')->assertExists($download->getAttribute('file_path'));
    expect($download->getAttribute('file_path'))->toStartWith('downloads/')->and($download->getAttribute('stored_name'))->not->toBe('template.pdf');
    $this->get(route('public.download', 'template-dokumen'))->assertOk()->assertDownload('template.pdf');
});

test('draft images are private and published images support alt text without svg uploads', function () {
    $this->actingAs(publicAdmin());
    $post = publicPost(['status' => 'DRAFT']);
    $payload = ['title' => $post->getAttribute('title'), 'slug' => $post->getAttribute('slug'), 'category_id' => $post->getAttribute('category_id'), 'content' => 'Isi', 'status' => 'DRAFT'];
    $this->put(route('public-content.update', ['news', $post->getKey()]), $payload + ['thumbnail' => UploadedFile::fake()->image('kegiatan.png'), 'thumbnail_alt' => 'Foto kegiatan resmi'])->assertRedirect();
    $this->get(route('public.image', ['post', $post->getAttribute('slug')]))->assertNotFound();
    $this->put(route('public-content.update', ['news', $post->getKey()]), array_replace($payload, ['status' => 'PUBLISHED', 'published_at' => now()->toDateTimeString()]))->assertRedirect();
    $this->get(route('public.article', $post->getAttribute('slug')))->assertOk()->assertSee('alt="Foto kegiatan resmi"', false);
    $this->get(route('public.image', ['post', $post->getAttribute('slug')]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->put(route('public-content.update', ['news', $post->getKey()]), $payload + ['thumbnail' => UploadedFile::fake()->createWithContent('bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'), 'thumbnail_alt' => 'SVG'])->assertSessionHasErrors('thumbnail');
});

test('organization editing prevents cycles and fixed institutional content cannot be created arbitrarily', function () {
    $this->actingAs(publicAdmin());
    $root = OrganizationMember::where('position', 'Wakil Rektor III')->firstOrFail();
    $child = OrganizationMember::where('position', 'Kepala LPKA')->firstOrFail();
    $this->put(route('public-content.update', ['organization', $root->getKey()]), ['position' => 'Wakil Rektor III', 'parent_id' => $child->getKey(), 'sort_order' => 1, 'is_active' => 1])->assertSessionHasErrors('parent_id');
    $this->post(route('public-content.store', 'pages'), ['title' => 'General CMS'])->assertForbidden();
    $page = Page::firstOrFail();
    $this->put(route('public-content.update', ['pages', $page->getKey()]), ['title' => 'Profil resmi', 'content' => 'Teks diperbarui', 'is_active' => 1])->assertRedirect();
    $this->get(route('public.profile', $page->getAttribute('slug')))->assertSee('Teks diperbarui');
});

test('public seeders are repeatable preserve edits and do not invent personnel or portal endpoints', function () {
    $page = Page::where('slug', 'visi-misi')->firstOrFail();
    $page->update(['content' => 'Visi resmi hasil edit', 'is_active' => false]);
    $this->seed(PublicWebsiteSeeder::class);
    expect($page->fresh()->getAttribute('content'))->toBe('Visi resmi hasil edit')->and($page->fresh()->getAttribute('is_active'))->toBeFalse()
        ->and(OrganizationMember::whereNotNull('name')->count())->toBe(0)->and(QuickLink::published()->count())->toBe(0)
        ->and(Page::count())->toBe(5)->and(OrganizationMember::count())->toBe(5);
});
