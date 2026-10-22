<?php

use App\Enums\ServiceFormProfile;
use App\Models\Agenda;
use App\Models\Division;
use App\Models\Ormawa;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PublicSiteSetting;
use App\Models\Questionnaire;
use App\Models\QuickLink;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\User;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\PublicWebsiteSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([DivisionSeeder::class, PublicWebsiteSeeder::class]);
    Storage::fake('public_media');
    Storage::fake('submissions');
    $this->travelTo(now()->setDate(2026, 10, 9)->setTime(9, 0));
});

function publicPagesDocument(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

test('secondary public routes share semantic headings breadcrumbs and the official chrome', function (string $name, array $parameters) {
    $response = $this->get(route($name, $parameters))->assertOk();
    $dom = publicPagesDocument($response->getContent());
    expect($dom->query('//main[@id="main-content"][@class="public-secondary"]')->length)->toBe(1)
        ->and($dom->query('//h1[@id="page-heading"]')->length)->toBe(1)
        ->and($dom->query('//h1')->length)->toBe(1)
        ->and($dom->query('//nav[@aria-label="Jejak navigasi"]//span[@aria-current="page"]')->length)->toBe(1)
        ->and($dom->query('//header//img[contains(@class,"public-brand-logo")]')->length)->toBe(1)
        ->and($dom->query('//footer//img[contains(@class,"public-brand-logo")]')->length)->toBe(1)
        ->and($dom->query('//nav[@aria-label="Navigasi publik mobile"]//a[@href="'.route('login').'"]')->length)->toBe(1);
})->with([
    ['public.profile', ['tentang-lpka']],
    ['public.profile', ['struktur-organisasi']], ['public.profile', ['tugas-fungsi']],
    ['public.division', ['penalaran-minat-dan-bakat']],
    ['public.division', ['kewirausahaan-dan-inkubator-bisnis']],
    ['public.division', ['konseling-dan-alumni']],
    ['public.services', []], ['public.guide', []], ['public.faq', []],
    ['public.ormawas', []], ['public.news', []], ['public.agendas', []],
    ['public.questionnaires', []], ['public.portal', []], ['public.downloads', []],
    ['public.contact', []], ['guest-submissions.tracking', []],
    ['public.letter-create', []], ['public.letter-tracking', []], ['guest-submissions.create', []],
]);

test('every role can return to the website with the admin return kept in the sidebar footer', function (string $role) {
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::active()->firstOrFail()->id : null])->assignRole($role);
    $response = $this->actingAs($actor)->get(route('dashboard'))->assertOk();
    $dom = publicPagesDocument($response->getContent());
    $links = $dom->query('//a[@data-website-return]');
    expect($links->length)->toBe($role === 'super_admin' ? 1 : 2)
        ->and($dom->query('//header//a[@data-website-return]')->length)->toBe($role === 'super_admin' ? 0 : 1)
        ->and($dom->query('//*[@data-flux-sidebar]//a[@data-website-return]')->length)->toBe(1);
    foreach ($links as $link) {
        expect(trim($link->textContent))->toBe('Kembali ke Website')
            ->and($link->getAttribute('href'))->toBe(route('home'))
            ->and($link->hasAttribute('wire:navigate'))->toBeFalse();
    }
    $home = $this->get(route('home'))->assertOk();
    $homeDom = publicPagesDocument($home->getContent());
    expect($homeDom->query('//nav[@aria-label="Navigasi publik mobile"]//a[@href="'.route('dashboard').'"]')->item(0)->textContent)->toBe('Dashboard');
    $this->get(route('dashboard'))->assertOk();
})->with(['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka']);

test('structure supplements the interactive diagram with a valid image at its original ratio and full size access', function () {
    $path = Storage::disk('public_media')->putFileAs('media', UploadedFile::fake()->image('structure.png', 900, 1400), 'structure.png');
    $setting = PublicSiteSetting::where('key', 'institution')->firstOrFail();
    $setting->update(['structure_image' => $path, 'structure_image_alt' => 'Struktur resmi dari CMS']);
    $response = $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertDontSee($path);
    $dom = publicPagesDocument($response->getContent());
    $image = $dom->query('//img[@class="public-structure-image"]')->item(0);
    expect($image->getAttribute('width'))->toBe('900')->and($image->getAttribute('height'))->toBe('1400')
        ->and($image->getAttribute('alt'))->toBe('Struktur resmi dari CMS');
    $link = $dom->query('//a[@aria-label="Buka gambar struktur organisasi ukuran penuh"]')->item(0);
    expect($link->getAttribute('href'))->toBe(route('public.image', ['structure', 'institution']))
        ->and($link->getAttribute('rel'))->toBe('noopener noreferrer');
    $this->get($link->getAttribute('href'))->assertOk();
    $setting->update(['structure_image' => 'media/missing.png']);
    $this->get(route('public.profile', 'struktur-organisasi'))->assertOk()->assertSee('Bagan internal LPKA')->assertDontSee('public-structure-image');
    $this->get(route('public.image', ['structure', 'institution']))->assertNotFound();
});

test('division rows retain actual descriptions destinations and escaped CMS text without changing the records', function () {
    $division = Division::where('code', 'PMB')->firstOrFail();
    $division->update(['description' => 'Deskripsi bagian resmi', 'duties' => "Tugas bagian\n<script>privateText()</script>"]);
    $service = ServiceType::factory()->create(['division_id' => $division->id, 'description' => 'Uraian layanan nyata']);
    $page = Page::where('slug', 'tentang-lpka')->firstOrFail();
    $before = $division->fresh()->getAttributes();
    $response = $this->get(route('public.division', $division->slug))->assertOk()->assertSee('Deskripsi bagian resmi')
        ->assertSee('Uraian layanan nyata')->assertSee(route('public.service', $service->slug), false)
        ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>privateText()', false);
    expect($division->fresh()->getAttributes())->toEqual($before);
    $this->get(route('public.profile', $page->slug))->assertOk()->assertSee($page->content);
    expect(publicPagesDocument($response->getContent())->query('//section[@id="division-services"]//a//h3')->length)->toBe(1);
});

test('service detail exposes responsive requirement metadata while guest intake retains all payload fields', function () {
    $service = ServiceType::factory()->create(['allow_guest' => true]);
    ServiceWorkflowStep::factory()->for($service)->create();
    $requirement = ServiceRequirement::factory()->for($service)->create(['name' => 'Dokumen yang dikonfigurasi', 'description' => 'Keterangan resmi', 'max_size_mb' => 20]);
    $response = $this->get(route('public.service', $service->slug))->assertOk()->assertSee('Dokumen yang dikonfigurasi')
        ->assertSee('Keterangan resmi')->assertSee('PDF, DOCX')->assertSee('20.00 MB')
        ->assertSee(route('guest-submissions.create', ['service_type_id' => $service->id]), false);
    $dom = publicPagesDocument($response->getContent());
    expect($dom->query('//article[@class="public-requirement"]/dl/div')->length)->toBe(3)
        ->and($dom->query('//section[@aria-labelledby="requirements-heading"]//table')->length)->toBe(0);
    $form = $this->get(route('guest-submissions.create', ['service_type_id' => $service->id]))->assertOk();
    $dom = publicPagesDocument($form->getContent());
    foreach (['guest_name', 'guest_nim', 'guest_study_program', 'guest_faculty', 'guest_email', 'guest_phone', 'title'] as $field) {
        expect($dom->query('//input[@name="'.$field.'"][@required]')->length)->toBe(1);
    }
    expect($dom->query('//form[@method="POST"][@enctype="multipart/form-data"]//input[@name="_token"]')->length)->toBe(1)
        ->and($dom->query('//input[@name="files['.$requirement->id.']"][@required]')->length)->toBe(1)
        ->and($dom->query('//input[@type="hidden"][@name="service_type_id"]')->item(0)->getAttribute('value'))->toBe((string) $service->id);
    $form->assertHeader('Cache-Control', 'no-store, private');
});

test('authenticated intake preserves standard LPJ and SK fields and draft versus send actions', function (ServiceFormProfile $profile) {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $service = ServiceType::factory()->create(['form_profile' => $profile]);
    $requirement = ServiceRequirement::factory()->for($service)->create(['allowed_extensions' => ['pdf']]);
    ServiceWorkflowStep::factory()->for($service)->create();
    $ormawa = Ormawa::factory()->create(['is_active' => true]);
    $response = $this->actingAs($student)->get(route('submissions.create', ['service_type_id' => $service->id]))->assertOk();
    $dom = publicPagesDocument($response->getContent());
    expect($dom->query('//div[contains(@class,"submission-intake")]')->length)->toBe(1)
        ->and($dom->query('//input[@name="files['.$requirement->id.']"]')->length)->toBe(1)
        ->and($dom->query('//button[@name="intent"][@value="draft"]')->length)->toBe(1)
        ->and($dom->query('//button[@name="intent"][@value="submit"]')->length)->toBe(1);
    if ($profile !== ServiceFormProfile::STANDARD) {
        expect($dom->query('//select[@name="ormawa_id"]/option[@value="'.$ormawa->id.'"]')->length)->toBe(1);
    }
    if ($profile === ServiceFormProfile::LPJ) {
        foreach (['activity_date', 'submitter_type', 'submitter_label'] as $field) {
            expect($dom->query('//*[@name="'.$field.'"]')->length)->toBe(1);
        }
    }
})->with([ServiceFormProfile::STANDARD, ServiceFormProfile::LPJ, ServiceFormProfile::ORMAWA_SK]);

test('external service actions and portal rows keep the exact safe configured destinations', function () {
    $url = 'https://docs.google.com/forms/d/e/actual-form/viewform?usp=sharing&ouid=123';
    $service = ServiceType::factory()->create(['submission_method' => 'EXTERNAL_LINK', 'external_url' => $url, 'external_cta_label' => 'Isi Formulir Prestasi']);
    foreach (['public.services' => [], 'public.service' => [$service->slug]] as $route => $parameters) {
        $response = $this->get(route($route, $parameters))->assertOk();
        $link = publicPagesDocument($response->getContent())->query('//main//a[@target="_blank"]')->item(0);
        expect($link->getAttribute('href'))->toBe($url)->and($link->getAttribute('rel'))->toBe('noopener noreferrer')
            ->and($link->textContent)->toContain('Isi Formulir Prestasi');
    }
    QuickLink::create(['name' => 'Portal aktual', 'url' => 'https://example.test/portal', 'is_active' => true]);
    $portal = $this->get(route('public.portal'))->assertOk();
    $link = publicPagesDocument($portal->getContent())->query('//main//a[@href="https://example.test/portal"]')->item(0);
    expect($link->getAttribute('rel'))->toBe('noopener noreferrer external');
});

test('agenda rows keep WIB calendar filters and exclude internal and inactive content', function () {
    $agenda = Agenda::factory()->create(['visibility' => 'PUBLIC', 'is_active' => true, 'start_at' => '2026-10-09 18:00:00']);
    Agenda::factory()->create(['visibility' => 'INTERNAL', 'is_active' => true, 'title' => 'INTERNAL-HIDDEN']);
    Agenda::factory()->create(['visibility' => 'PUBLIC', 'title' => 'INACTIVE-HIDDEN']);
    $response = $this->get(route('public.agendas', ['month' => 10, 'year' => 2026, 'date' => '2026-10-10']))->assertOk()
        ->assertSee($agenda->title)->assertSee('10/10/2026 01:00')->assertSee('WIB')->assertDontSee('INTERNAL-HIDDEN')->assertDontSee('INACTIVE-HIDDEN');
    $dom = publicPagesDocument($response->getContent());
    expect($dom->query('//article[@class="public-agenda-row"]')->length)->toBe(1)
        ->and($dom->query('//table/caption')->length)->toBe(1)
        ->and($dom->query('//article[@class="public-agenda-row"]//a')->item(0)->getAttribute('href'))->toBe(route('public.agenda', $agenda));
    $this->get(route('public.agenda', $agenda))->assertOk()->assertSee('Jadwal (WIB)');
});

test('news and organization details preserve publication rules real images and back navigation', function () {
    $category = PostCategory::create(['name' => 'Kategori aktual', 'slug' => 'kategori-aktual']);
    $post = Post::create(['category_id' => $category->id, 'title' => 'Berita dari CMS', 'slug' => 'berita-cms', 'content' => 'Isi resmi', 'status' => 'PUBLISHED', 'published_at' => now()]);
    $draft = Post::create(['category_id' => $category->id, 'title' => 'DRAFT-HIDDEN', 'slug' => 'draft-hidden', 'content' => 'Privat', 'status' => 'DRAFT']);
    $ormawa = Ormawa::factory()->create(['is_active' => true, 'logo' => 'media/missing.png', 'logo_alt' => 'Logo organisasi dari CMS']);
    $inactive = Ormawa::factory()->create(['name' => 'INACTIVE-HIDDEN']);
    $this->get(route('public.news', ['kategori' => $category->slug]))->assertOk()->assertSee($post->title)->assertDontSee($draft->title);
    $this->get(route('public.article', $post->slug))->assertOk()->assertSee('Isi resmi')->assertSee('Kembali ke berita');
    $this->get(route('public.article', $draft->slug))->assertNotFound();
    $this->get(route('public.ormawas'))->assertOk()->assertSee($ormawa->name)->assertDontSee($inactive->name);
    $this->get(route('public.ormawa', $ormawa->slug))->assertOk()->assertSee('Gambar belum tersedia')->assertDontSee('src="/media/ormawa/', false);
    $this->get(route('public.ormawa', $inactive->slug))->assertNotFound();
});

test('dynamic questionnaire controls retain all question types labels errors and CSRF', function () {
    $survey = Questionnaire::create(['title' => 'Evaluasi dari CMS', 'slug' => 'evaluasi-cms', 'access_type' => 'PUBLIC', 'is_active' => true]);
    $questions = [];
    foreach (['text', 'textarea', 'radio', 'checkbox', 'select', 'rating'] as $index => $type) {
        $question = $survey->questions()->create(['question_text' => 'Pertanyaan '.$type, 'question_type' => $type, 'is_required' => true, 'sort_order' => $index + 1, 'rating_min' => $type === 'rating' ? 1 : null, 'rating_max' => $type === 'rating' ? 5 : null]);
        if ($question->hasChoices()) {
            $question->options()->create(['option_text' => 'Pilihan dari CMS', 'sort_order' => 1]);
        }
        $questions[] = $question;
    }
    $response = $this->get(route('public.questionnaire', $survey->slug))->assertOk();
    $dom = publicPagesDocument($response->getContent());
    foreach ($questions as $question) {
        $name = 'answers['.$question->id.']'.($question->question_type === 'checkbox' ? '[]' : '');
        expect($dom->query('//*[@name="'.$name.'"]')->length)->toBeGreaterThan(0)
            ->and($dom->query('//*[@id="answer-'.$question->id.'-error"]')->length)->toBe(1);
    }
    expect($dom->query('//form//input[@name="_token"]')->length)->toBe(1);
    $this->get(route('public.questionnaires'))->assertOk()->assertSee('Evaluasi dari CMS');
});

test('both tracking modes preserve verification controls and private response headers', function () {
    $ordinary = $this->get(route('guest-submissions.tracking'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $dom = publicPagesDocument($ordinary->getContent());
    foreach (['tracking_code', 'email', 'nim'] as $field) {
        expect($dom->query('//input[@name="'.$field.'"]')->length)->toBe(1);
    }
    $letter = $this->get(route('public.letter-tracking'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $dom = publicPagesDocument($letter->getContent());
    expect($dom->query('//input[@name="receipt_secret"][@type="password"][@required]')->length)->toBe(1)
        ->and($dom->query('//nav[@aria-label="Jenis pemeriksaan status"]//a[@aria-current="page"]')->item(0)->textContent)->toBe('Status Surat Masuk');
});

test('correspondence intake retains its single PDF metadata fields and session gated receipt', function () {
    $service = ServiceType::factory()->create(['form_profile' => ServiceFormProfile::CORRESPONDENCE, 'allow_guest' => true]);
    ServiceRequirement::factory()->for($service)->create(['allowed_extensions' => ['pdf'], 'max_size_mb' => 20]);
    $response = $this->get(route('public.letter-create'))->assertOk();
    $dom = publicPagesDocument($response->getContent());
    foreach (['sender_name', 'sender_origin', 'nim', 'ormawa_id', 'organization_name', 'email', 'phone', 'subject', 'note'] as $field) {
        expect($dom->query('//*[@name="'.$field.'"]')->length)->toBe(1);
    }
    expect($dom->query('//input[@type="file"][@name="file"][@required]')->length)->toBe(1)
        ->and($dom->query('//form[@enctype="multipart/form-data"]//input[@name="_token"]')->length)->toBe(1);
    $this->get(route('public.letter-receipt'))->assertNotFound();
    $this->withSession(['letter_receipt' => ['tracking_code' => 'LPKA-2026-QATEST', 'receipt_secret' => 'session-only-secret', 'received_at' => now()->toIso8601String()]])
        ->get(route('public.letter-receipt'))->assertOk()->assertSee('session-only-secret')->assertHeader('Cache-Control', 'no-store, private');
    $this->get(route('public.letter-tracking'))->assertOk()->assertDontSee('session-only-secret');
});
