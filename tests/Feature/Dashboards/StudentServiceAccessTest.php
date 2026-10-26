<?php

use App\Models\Division;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\PublicWebsite\PublicSiteQuery;
use Illuminate\Support\Facades\DB;

function studentServiceDom(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

it('retains the achievement overview with exactly two hero actions and the ordered service sidebar link', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $response = $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertSee('Perjalanan Prestasimu')
        ->assertSee('Peringkat Saya')->assertSee('Prestasi Terbaru')->assertSee('AKSES LAYANAN LPKA');
    $dom = studentServiceDom($response->getContent());
    $hero = '//header[contains(@class,"student-ach-hero")]';
    expect($dom->query($hero.'//a')->length)->toBe(2)
        ->and($dom->query($hero.'//a[@href="'.route('achievements.create').'"]')->length)->toBe(1)
        ->and($dom->query($hero.'//a[@href="'.route('student-services.index').'"]')->item(0)->textContent)->toBe('Ajukan Layanan')
        ->and($dom->query('//section[@aria-labelledby="student-services-heading"]/preceding-sibling::section[1][@aria-labelledby="student-rank-heading"]')->length)->toBe(1)
        ->and($dom->query('//section[@aria-labelledby="student-services-heading"]//a[@href="'.route('student-services.index').'"]')->length)->toBe(1);
    $links = $dom->query('//*[@aria-label="Menu mahasiswa"]//a');
    $urls = [];
    foreach ($links as $link) {
        $urls[] = $link->getAttribute('href');
    }
    expect($urls)->toBe([route('dashboard'), route('student-services.index'), route('student-services.index', ['tab' => 'applications']), route('achievements.index'), route('ai.assistant'), route('profile.edit')]);
    $this->get(route('student-services.index'))->assertOk();
    $this->get(route('achievements.create'))->assertOk();
    $this->get(route('achievements.index'))->assertOk();
    expect($response->viewData('studentDashboard')['stats'])->toBe(['total' => 0, 'pending' => 0, 'verified' => 0, 'corrections' => 0]);
});

it('uses published catalogue records and excludes inactive archived private and inactive division services', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $division = Division::factory()->create(['code' => 'KWI', 'name' => 'Kewirausahaan dan Inkubator Bisnis']);
    $service = ServiceType::factory()->create(['division_id' => $division->id, 'name' => 'Program Wirausaha Resmi', 'description' => 'Pembinaan usaha mahasiswa',
        'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.org/kewirausahaan']);
    ServiceType::factory()->create(['name' => 'HIDDEN-INACTIVE', 'is_active' => false, 'external_url' => 'https://example.org/private-inactive']);
    ServiceType::factory()->create(['name' => 'HIDDEN-PRIVATE', 'is_public' => false, 'external_url' => 'https://example.org/private-catalogue']);
    ServiceType::factory()->create(['name' => 'HIDDEN-ARCHIVED', 'is_active' => false, 'archived_at' => now()]);
    ServiceType::factory()->create(['name' => 'HIDDEN-DIVISION', 'division_id' => Division::factory()->create(['is_active' => false])->id]);
    ServiceType::factory()->create(['name' => 'HIDDEN-REGISTER-DUPLICATE', 'achievement_register_enabled' => true,
        'division_id' => Division::factory()->create(['code' => 'PMB'])->id]);
    $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertSee($service->name)->assertSee($division->name)->assertSee('Pembinaan usaha mahasiswa')
        ->assertDontSee('HIDDEN-')->assertDontSee('private-inactive')->assertDontSee('private-catalogue');
    $this->get(route('student-services.index'))->assertOk()->assertSee($service->name)->assertDontSee('HIDDEN-')->assertDontSee('private-catalogue');
    $this->get(route('public.services'))->assertOk()->assertSee($service->name)->assertDontSee('HIDDEN-INACTIVE')->assertDontSee('HIDDEN-PRIVATE')->assertDontSee('HIDDEN-ARCHIVED')->assertDontSee('HIDDEN-DIVISION');
});

it('opens proposal and LPJ details before their exact configured external forms without reviving internal intake', function () {
    $student = User::factory()->create(['nim' => 'PRIVATE-STUDENT-NIM', 'phone' => '081234567890'])->assignRole('mahasiswa');
    $proposal = ServiceType::factory()->create(['name' => 'Proposal Kegiatan Resmi', 'code' => 'PROP', 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.org/proposal?source=lpka&mode=student']);
    $lpj = ServiceType::factory()->create(['name' => 'Laporan Pertanggungjawaban', 'form_profile' => 'LPJ', 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.org/lpj']);
    $legacy = Submission::factory()->create(['service_type_id' => $proposal->id, 'user_id' => $student->id, 'division_id' => $proposal->division_id, 'title' => 'PRIVATE-HISTORICAL-SUBMISSION']);
    $before = $legacy->fresh()->getAttributes();
    $response = $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertDontSee($legacy->title)->assertDontSee($legacy->tracking_code);
    $dom = studentServiceDom($response->getContent());
    $grid = '//section[@aria-labelledby="student-services-heading"]';
    foreach ([$proposal, $lpj] as $service) {
        expect($dom->query($grid.'//a[@href="'.route('student-services.show', $service->slug).'"]')->length)->toBe(1);
        $detail = $this->get(route('student-services.show', $service->slug))->assertOk()->assertSee($service->name);
        $detailDom = studentServiceDom($detail->getContent());
        $link = $detailDom->query('//a[@href="'.$service->external_url.'"]')->item(0);
        expect($link)->not->toBeNull()->and($link->getAttribute('target'))->toBe('_blank')->and($link->getAttribute('rel'))->toBe('noopener noreferrer')
            ->and($link->hasAttribute('wire:navigate'))->toBeFalse();
        expect($link->getAttribute('href'))->not->toContain($student->nim)->not->toContain($student->email)->not->toContain($student->phone);
        $response->assertDontSee(route('submissions.create', ['service_type_id' => $service->id]), false);
    }
    foreach ($dom->query($grid.'//a') as $link) {
        expect($link->getAttribute('href'))->not->toContain($student->nim)->not->toContain($student->email)->not->toContain($student->phone);
    }
    $this->get('/dashboard/pengajuan/proposal-lpj')->assertRedirect(route('student-services.index'));
    $this->postJson('/dashboard/pengajuan/'.$legacy->id.'/lpj', [])->assertGone();
    expect($legacy->fresh()->getAttributes())->toBe($before)->and(Submission::count())->toBe(1);
});

it('uses information links when an external form is missing or an unsafe legacy URL is stored', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $unconfigured = ServiceType::factory()->create(['name' => 'Informasi Proposal', 'code' => 'PROP']);
    $services = [$unconfigured];
    foreach (['javascript:alert(1)', 'http://forms.example.org/insecure', 'https://user:pass@example.org/private'] as $i => $badUrl) {
        $service = ServiceType::factory()->create(['name' => 'Informasi layanan '.$i, 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.org/valid']);
        DB::table('service_types')->where('id', $service->id)->update(['external_url' => $badUrl]);
        $services[] = $service;
    }
    $response = $this->actingAs($student)->get(route('dashboard'))->assertOk();
    $dom = studentServiceDom($response->getContent());
    expect($dom->query('//section[@aria-labelledby="student-services-heading"]//a[@target="_blank"]')->length)->toBe(0)
        ->and($dom->query('//a[@class="student-service-card-link"]')->length)->toBe(4);
    foreach ($services as $service) {
        $response->assertSee(route('student-services.show', $service->slug), false)->assertDontSee(route('submissions.create', ['service_type_id' => $service->id]), false);
        $this->get(route('student-services.show', $service->slug))->assertOk()->assertSee($service->acceptsInternalSubmissions() ? 'Layanan internal sedang dikonfigurasi.' : 'Formulir belum tersedia.')->assertDontSee('Buka Formulir');
    }
    $response->assertDontSee('javascript:alert(1)', false)->assertDontSee('https://user:pass@example.org/private', false)->assertDontSee('http://forms.example.org/insecure', false);
});

it('limits the preview to six real services while the complete catalogue remains accessible', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    for ($i = 1; $i <= 9; $i++) {
        ServiceType::factory()->create(['name' => 'Layanan resmi '.$i, 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.org/form-'.$i]);
    }
    $before = DB::table('service_types')->orderBy('id')->get()->toJson();
    $response = $this->actingAs($student)->get(route('dashboard'))->assertOk();
    expect($response->viewData('studentDashboard')['services'])->toHaveCount(6)
        ->and(studentServiceDom($response->getContent())->query('//article[@class="student-service-card"]')->length)->toBe(6);
    $response->assertDontSee('Layanan resmi 7')->assertDontSee('Layanan resmi 8')->assertDontSee('Layanan resmi 9');
    $this->get(route('student-services.index'))->assertOk()->assertSee('Layanan resmi 9');
    expect(app(PublicSiteQuery::class)->catalogue([])['services']->total())->toBe(9)
        ->and(DB::table('service_types')->orderBy('id')->get()->toJson())->toBe($before);
});

it('keeps a useful catalogue entry point when there are no published services and does not add the panel to other roles', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    ServiceType::factory()->create(['is_active' => false, 'name' => 'PRIVATE-DRAFT-SERVICE']);
    $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertSee('Belum ada layanan lain yang dipublikasikan.')
        ->assertSee('Lihat Semua Layanan')->assertDontSee('PRIVATE-DRAFT-SERVICE');
    foreach (['super_admin', 'kepala_bagian', 'kepala_lpka'] as $role) {
        $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null])->assignRole($role);
        $this->actingAs($actor)->get(route('dashboard'))->assertOk()->assertDontSee('student-service-grid', false)->assertDontSee('student-services-heading', false);
    }
});

it('keeps cards compact and renders requirements and external actions on the selected dashboard detail', function () {
    $student = User::factory()->create(['nim' => 'PRIVATE-NIM-123'])->assignRole('mahasiswa');
    $service = ServiceType::factory()->create(['name' => 'Formulir Kegiatan Resmi', 'code' => 'PROP', 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.org/official?source=lpka&mode=student']);
    for ($i = 1; $i <= 4; $i++) {
        ServiceRequirement::factory()->for($service)->create(['name' => 'Dokumen resmi '.$i, 'document_code' => 'DOC-'.$i, 'is_required' => $i !== 4]);
    }
    $service->workflowSteps()->create(['role_key' => 'super_admin', 'step_order' => 1, 'name' => 'PRIVATE-WORKFLOW-NAME', 'description' => 'PRIVATE-WORKFLOW-INSTRUCTION', 'is_required' => true]);
    $before = DB::table('service_requirements')->orderBy('id')->get()->toJson();
    $response = $this->actingAs($student)->get(route('student-services.index'))->assertOk()->assertViewIs('dashboards.student-service-catalogue')
        ->assertSee('Pilih layanan kemahasiswaan dan akses formulir yang tersedia.')
        ->assertDontSee('Dokumen resmi 1')->assertDontSee('PRIVATE-WORKFLOW');
    $response->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $dom = studentServiceDom($response->getContent());
    expect($dom->query('//*[@data-flux-sidebar]')->length)->toBe(1)
        ->and($dom->query('//header[contains(@class,"dashboard-topbar")]')->length)->toBe(1)
        ->and($dom->query('//h1')->item(0)->textContent)->toBe('Layanan LPKA')
        ->and($dom->query('//*[@aria-label="Menu mahasiswa"]//a[@href="'.route('student-services.index').'"][@aria-current="page"]')->length)->toBe(1);
    $card = $dom->query('//article[@id="layanan-'.$service->id.'"]')->item(0);
    $link = $dom->query('.//a', $card)->item(0);
    expect($dom->query('.//a', $card)->length)->toBe(1)
        ->and($link->getAttribute('href'))->toBe(route('student-services.show', $service->slug))
        ->and($link->getAttribute('target'))->toBe('')
        ->and($link->hasAttribute('wire:navigate'))->toBeTrue()
        ->and($dom->query('.//details', $card)->length)->toBe(0)
        ->and(DB::table('service_requirements')->orderBy('id')->get()->toJson())->toBe($before);
    $response->assertDontSee(route('public.service', $service->slug), false)->assertDontSee(route('submissions.create', ['service_type_id' => $service->id]), false);
    $detail = $this->get(route('student-services.show', $service->slug))->assertOk()->assertSee('Persyaratan')->assertSee('Dokumen resmi 1')->assertSee('Dokumen resmi 4')->assertSee('Opsional')->assertDontSee('PRIVATE-WORKFLOW');
    $detailDom = studentServiceDom($detail->getContent());
    expect($detailDom->query('//a[@href="'.$service->external_url.'"][@target="_blank"][@rel="noopener noreferrer"]')->length)->toBe(1)
        ->and(DB::table('service_requirements')->orderBy('id')->get()->toJson())->toBe($before);
    $this->post(route('student-services.index'), [])->assertStatus(405);
    expect(Submission::count())->toBe(0);
});

it('shows unavailable form status without placeholder or public intermediary links on the dashboard catalogue', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $service = ServiceType::factory()->create(['code' => 'PROP', 'name' => 'Informasi tanpa formulir']);
    $unsafe = ServiceType::factory()->create(['name' => 'URL lama tidak aman', 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.org/valid']);
    DB::table('service_types')->where('id', $unsafe->id)->update(['external_url' => 'javascript:alert(1)']);
    $response = $this->actingAs($student)->get(route('student-services.index'))->assertOk()->assertSee($service->name)
        ->assertSee('Lihat Detail')->assertDontSee('Buka Formulir')->assertDontSee('javascript:alert(1)', false);
    $dom = studentServiceDom($response->getContent());
    expect($dom->query('//article[contains(@class,"student-service-card")]//a')->length)->toBe(2)
        ->and($dom->query('//article[contains(@class,"student-service-card")]//button')->length)->toBe(0);
    foreach ([$service, $unsafe] as $record) {
        $this->get(route('student-services.show', $record->slug))->assertOk()->assertSee($record->acceptsInternalSubmissions() ? 'Layanan internal sedang dikonfigurasi.' : 'Formulir belum tersedia.')->assertDontSee('Buka Formulir');
    }
    $this->get(route('dashboard'))->assertOk()->assertSee(route('student-services.show', $service->slug), false);
});

it('searches and paginates the same catalogue while retaining publication scope and private student data', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    for ($i = 1; $i <= 14; $i++) {
        ServiceType::factory()->create(['name' => 'Layanan Resmi '.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
    }
    ServiceType::factory()->create(['name' => 'PRIVATE-HIDDEN-CATALOGUE', 'is_public' => false]);
    $this->actingAs($student)->get(route('student-services.index'))->assertOk()->assertViewHas('services', fn ($rows) => $rows->total() === 14 && $rows->count() === 12)
        ->assertDontSee('PRIVATE-HIDDEN-CATALOGUE');
    $this->get(route('student-services.index', ['page' => 2]))->assertOk()->assertViewHas('services', fn ($rows) => $rows->total() === 14 && $rows->count() === 2)->assertSee('Layanan Resmi 14');
    $this->get(route('student-services.index', ['q' => 'Layanan Resmi 14', 'student' => false, 'is_public' => false]))->assertOk()
        ->assertSee('Layanan Resmi 14')->assertDontSee('Layanan Resmi 01')->assertViewHas('services', fn ($rows) => $rows->total() === 1);
    $this->get(route('student-services.index', ['q' => "%' OR 1=1 --"]))->assertOk()->assertSee('Layanan tidak ditemukan.')
        ->assertDontSee('PRIVATE-HIDDEN-CATALOGUE')->assertViewHas('services', fn ($rows) => $rows->total() === 0);
    expect(app(PublicSiteQuery::class)->catalogue([])['services']->total())->toBe(14);
});

it('keeps invalid search and pagination inside the dashboard with validation errors', function (array $query, string $field) {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($student)->get(route('student-services.index', $query))->assertRedirect(route('student-services.index'))->assertSessionHasErrors($field);
})->with([[['q' => ['unexpected']], 'q'], [['q' => str_repeat('a', 101)], 'q'], [['page' => -1], 'page']]);

it('requires authentication and verified email for the student catalogue', function () {
    $this->get(route('student-services.index'))->assertRedirect(route('login'));
    $service = ServiceType::factory()->create();
    $this->get(route('student-services.show', $service->slug))->assertRedirect(route('login'));
    $student = User::factory()->unverified()->create()->assignRole('mahasiswa');
    $this->actingAs($student)->get(route('student-services.index'))->assertRedirect(route('verification.notice'));
    $this->get(route('student-services.show', $service->slug))->assertRedirect(route('verification.notice'));
});

it('denies staff mixed roles inactive students and revoked dashboard capability', function (string $kind) {
    $role = in_array($kind, ['super_admin', 'kepala_bagian', 'kepala_lpka'], true) ? $kind : 'mahasiswa';
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null, 'is_active' => $kind !== 'inactive'])->assignRole($role);
    if ($kind === 'mixed') {
        $actor->assignRole('super_admin');
    }
    if ($kind === 'revoked') {
        $actor->roles()->firstOrFail()->revokePermissionTo('view-submission');
    }
    $this->actingAs($actor)->get(route('student-services.index'))->assertForbidden();
    $this->get(route('student-services.show', 'any-service'))->assertForbidden();
})->with(['super_admin', 'kepala_bagian', 'kepala_lpka', 'mixed', 'inactive', 'revoked']);
