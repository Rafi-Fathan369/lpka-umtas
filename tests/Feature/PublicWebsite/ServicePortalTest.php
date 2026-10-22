<?php

use App\Models\AuditLog;
use App\Models\Division;
use App\Models\PublicSiteSetting;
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
    $this->portalSite = PublicSiteSetting::where('key', 'institution')->firstOrFail();
});

function portalSettings(array $extra = []): array
{
    return $extra + ['services_hero_x' => 50, 'services_hero_y' => 50, 'services_hero_shade' => 30];
}

test('portal renders real service counts cards and filters without exposing inactive or private services', function () {
    $division = Division::where('code', 'PMB')->firstOrFail();
    $service = ServiceType::factory()->create(['division_id' => $division->id, 'name' => 'Kegiatan resmi', 'description' => 'Dokumen kegiatan kampus']);
    ServiceWorkflowStep::factory()->for($service)->create();
    ServiceRequirement::factory()->for($service)->create(['is_required' => true]);
    ServiceRequirement::factory()->for($service)->create(['is_required' => false, 'document_code' => 'OPTIONAL']);
    ServiceType::factory()->create(['name' => 'HIDDEN-INACTIVE', 'is_active' => false]);
    ServiceType::factory()->create(['name' => 'HIDDEN-PRIVATE', 'is_public' => false]);
    $this->get(route('public.services'))->assertOk()->assertSee('Kegiatan resmi')->assertSee('1 dokumen wajib')
        ->assertSee('service-hero-art')->assertSee('service-portal-card')->assertSee('Lihat Detail')
        ->assertSee('Untuk Mahasiswa UMTAS')->assertDontSee('HIDDEN-')->assertSee('1 layanan');
    $this->get(route('public.services', ['q' => 'Kegiatan', 'bagian' => 'PMB']))->assertOk()->assertSee('Kegiatan resmi');
    $this->get(route('public.services', ['bagian' => 'KAL']))->assertOk()->assertDontSee('Kegiatan resmi')->assertSee('Layanan tidak ditemukan');
    $institution = ServiceType::factory()->create(['division_id' => null, 'name' => 'Layanan lembaga']);
    $this->get(route('public.services', ['bagian' => 'lpka']))->assertOk()->assertSee($institution->name)->assertDontSee('Kegiatan resmi');
    $this->get(route('public.services', ['q' => 'tidakada']))->assertOk()->assertSee('0 layanan')->assertSee('Layanan tidak ditemukan');
    $this->getJson(route('public.services', ['q' => ['bad']]))->assertUnprocessable();
    $this->getJson(route('public.services', ['bagian' => 'unknown']))->assertUnprocessable();
});

test('portal preserves pagination and query filters', function () {
    $division = Division::where('code', 'PMB')->firstOrFail();
    ServiceType::factory()->count(14)->create(['division_id' => $division->id, 'description' => 'Pilihan kampus']);
    $this->get(route('public.services', ['q' => 'Pilihan', 'bagian' => 'PMB']))->assertOk()
        ->assertViewHas('services', fn ($services) => $services->total() === 14 && $services->count() === 12)
        ->assertSee('bagian=PMB', false)->assertSee('q=Pilihan', false);
    $this->get(route('public.services', ['q' => 'Pilihan', 'bagian' => 'PMB', 'page' => 2]))->assertOk()
        ->assertViewHas('services', fn ($services) => $services->count() === 2);
});

test('correspondence is routed by profile external CTA remains exact and unready services offer information', function () {
    $letter = ServiceType::factory()->create(['name' => 'Nama master surat', 'form_profile' => 'CORRESPONDENCE', 'allow_guest' => true]);
    ServiceRequirement::factory()->for($letter)->create(['allowed_extensions' => ['pdf'], 'max_size_mb' => 20, 'is_required' => true]);
    $external = ServiceType::factory()->create(['submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://example.edu/form?source=lpka', 'external_cta_label' => 'Form resmi']);
    $notReady = ServiceType::factory()->create(['name' => 'Belum siap']);
    $this->get(route('public.services'))->assertOk()->assertSee(route('public.letter-create'), false)
        ->assertSee($external->external_url)->assertSee('Form resmi')->assertSee('rel="noopener noreferrer"', false)
        ->assertSee(route('public.service', $notReady->slug), false)->assertSee('Belum menerima pengajuan');
    $this->get(route('public.service', $letter->slug))->assertOk()->assertSee(route('public.letter-create'), false);
});

test('LPJ catalogue and detail guide applicants to their proposal rather than a free LPJ form', function () {
    $lpj = ServiceType::factory()->create(['form_profile' => 'LPJ', 'name' => 'LPJ resmi']);
    ServiceRequirement::factory()->for($lpj)->create(['allowed_extensions' => ['pdf'], 'is_required' => true, 'max_size_mb' => 20]);
    ServiceWorkflowStep::factory()->for($lpj)->create();
    $this->get(route('public.services'))->assertOk()->assertSee('Buka proposal saya')->assertSee('Tindak lanjut proposal');
    $this->get(route('public.service', $lpj->slug))->assertOk()->assertSee('tanggalnya diverifikasi Admin')
        ->assertSee(route('submissions.index'), false)->assertDontSee('Masuk untuk Mengajukan')->assertDontSee('Ajukan sebagai tamu');
    $this->get(route('submissions.index'))->assertRedirect(route('login'));
    expect(session('url.intended'))->toBe(route('submissions.index'));
});

test('ordinary service uses its own authenticated intake URL and preserves intended login destination', function () {
    $service = ServiceType::factory()->create();
    ServiceWorkflowStep::factory()->for($service)->create();
    $destination = route('submissions.create', ['service_type_id' => $service->id]);
    $this->get(route('public.service', $service->slug))->assertOk()->assertSee($destination, false);
    $this->get($destination)->assertRedirect(route('login'));
    expect(session('url.intended'))->toBe($destination);
});

test('authorized CMS uploads replaces repositions and removes only the service hero', function () {
    $actor = User::factory()->create()->assignRole('super_admin');
    $original = $this->portalSite->getAttributes();
    $route = route('public-content.update', ['services-page', $this->portalSite->id]);
    $this->actingAs($actor)->get(route('public-content.edit', ['services-page', $this->portalSite->id]))->assertOk()
        ->assertSee('data-service-hero-preview', false)->assertSee('type="range"', false);
    $this->put($route, portalSettings(['services_hero_image' => UploadedFile::fake()->image('campus.png'), 'services_hero_alt' => 'Kegiatan resmi kampus', 'services_hero_x' => 72, 'services_hero_y' => 35, 'services_hero_shade' => 40]))
        ->assertSessionHasNoErrors()->assertRedirect();
    $site = $this->portalSite->fresh();
    $first = $site->services_hero_image;
    Storage::disk('public_media')->assertExists($first);
    expect($site->services_hero_x)->toBe(72)->and($site->services_hero_shade)->toBe(40)
        ->and($site->hero_image)->toBe($original['hero_image'])->and($site->institution_name)->toBe($original['institution_name']);
    $this->get(route('public.services'))->assertOk()->assertSee('Kegiatan resmi kampus')->assertSee('--hero-x: 72%', false)
        ->assertSee('--hero-shade: 0.4', false)->assertDontSee($first);
    $this->get(route('public.image', ['services', 'institution']))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->put($route, portalSettings(['services_hero_image' => UploadedFile::fake()->image('replacement.jpg'), 'services_hero_alt' => 'Foto pengganti']))->assertSessionHasNoErrors();
    expect($this->portalSite->fresh()->services_hero_image)->not->toBe($first);
    Storage::disk('public_media')->assertExists($first);
    $this->put($route, portalSettings(['remove_services_hero_image' => 1]))->assertSessionHasNoErrors();
    expect($this->portalSite->fresh()->services_hero_image)->toBeNull();
    $this->get(route('public.services'))->assertOk()->assertSee('service-hero-art')->assertDontSee('class="service-photo"', false);
    $this->get(route('public.image', ['services', 'institution']))->assertNotFound();
    expect(AuditLog::where('event', 'PUBLIC_CONTENT_SAVED')->get()->contains(fn ($log) => ($log->metadata['section'] ?? '') === 'services-page'))->toBeTrue();
});

test('service hero rejects spoofed content oversize files and invalid crop shade', function () {
    $this->actingAs(User::factory()->create()->assignRole('super_admin'));
    $route = route('public-content.update', ['services-page', $this->portalSite->id]);
    $this->put($route, portalSettings(['services_hero_shade' => 71]))->assertSessionHasErrors('services_hero_shade');
    $this->put($route, portalSettings(['services_hero_x' => -1]))->assertSessionHasErrors('services_hero_x');
    $this->put($route, portalSettings(['services_hero_image' => UploadedFile::fake()->createWithContent('fake.png', '<?php echo 1;'), 'services_hero_alt' => 'Invalid']))->assertSessionHasErrors('services_hero_image');
    $this->put($route, portalSettings(['services_hero_image' => UploadedFile::fake()->image('large.png')->size(4097), 'services_hero_alt' => 'Too large']))->assertSessionHasErrors('services_hero_image');
    $this->put($route, portalSettings(['services_hero_image' => UploadedFile::fake()->createWithContent('vector.svg', '<svg/>'), 'services_hero_alt' => 'SVG']))->assertSessionHasErrors('services_hero_image');
    expect($this->portalSite->fresh()->services_hero_image)->toBeNull();
});

test('students and heads cannot alter service hero settings or preview stored media', function (string $role) {
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::active()->firstOrFail()->id : null])->assignRole($role);
    $this->actingAs($actor)->put(route('public-content.update', ['services-page', $this->portalSite->id]), portalSettings())->assertForbidden();
    $this->get(route('public-content.edit', ['services-page', $this->portalSite->id]))->assertForbidden();
    $this->get(route('public-content.media-preview', ['services-page', $this->portalSite->id, 'services_hero_image']))->assertForbidden();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);
