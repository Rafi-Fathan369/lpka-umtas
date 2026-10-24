<?php

use App\Actions\Correspondence\DisposeLetterAction;
use App\Actions\Correspondence\ReceiveLetterAction;
use App\Actions\Correspondence\UpdateLetterAction;
use App\Actions\Services\ChangeServiceLifecycleAction;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\Ormawa;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\Ai\KnowledgeCatalog;
use App\Services\PublicWebsite\PublicMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('public_media');
    Storage::fake('submissions');
    $this->admin = User::factory()->create()->assignRole('super_admin');
});

function followupServiceData(array $extra = []): array
{
    return array_replace(['division_id' => null, 'code' => 'INSTITUSI', 'name' => 'Layanan institusi', 'slug' => 'layanan-institusi', 'description' => 'Informasi resmi yang disimpan administrator.', 'allow_guest' => false, 'is_confidential' => false, 'is_active' => true, 'is_public' => true, 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.test/application', 'external_cta_label' => 'Isi permohonan', 'form_profile' => 'STANDARD'], $extra);
}

function followupLetter(): ServiceType
{
    $service = ServiceType::factory()->create(['division_id' => null, 'form_profile' => 'CORRESPONDENCE', 'allow_guest' => true]);
    $service->requirements()->create(['name' => 'Surat', 'document_code' => 'PDF', 'allowed_extensions' => ['pdf'], 'is_required' => true, 'max_size_mb' => 20, 'sort_order' => 1]);

    return $service;
}

function followupLetterData(): array
{
    return ['sender_name' => 'Pengirim uji', 'sender_origin' => 'INSTANSI_LUAR', 'organization_name' => 'Instansi uji', 'email' => 'letter@example.test', 'subject' => 'Surat untuk LPKA', 'note' => 'Keterangan pengirim'];
}

function followupPdf(int $bytes = 1024): UploadedFile
{
    return UploadedFile::fake()->createWithContent('letter.pdf', "%PDF-1.4\n".str_repeat(' ', $bytes - 18)."\n%%EOF\n");
}

function followupMediaData(string $section, array $extra = []): array
{
    $data = $section === 'news'
        ? ['title' => 'Berita resmi', 'slug' => 'berita-resmi', 'category_id' => PostCategory::create(['name' => 'Kegiatan', 'slug' => 'kegiatan'])->id, 'content' => 'Isi resmi', 'thumbnail_alt' => 'Dokumentasi kegiatan', 'status' => 'PUBLISHED', 'published_at' => now()->subMinute()->toDateTimeString()]
        : ['name' => 'UKM Musik', 'slug' => 'ukm-musik', 'category' => 'UKM', 'logo_alt' => 'Logo UKM Musik', 'description' => 'Deskripsi UKM', 'instagram_url' => 'https://www.instagram.com/ukm_musik/', 'sort_order' => 1, 'is_active' => true];

    return array_replace($data, $extra);
}

test('unified management edits public institution ownership url cta and saved descriptions', function () {
    $this->actingAs($this->admin)->get(route('services.operational-setup'))->assertRedirect(route('services.index'));
    $this->get(route('services.index'))->assertOk()->assertSee('Manajemen Layanan')->assertSee('Konfigurasi profil khusus')->assertDontSee('Konfigurasi awal LPJ, SK dan Kirim Surat');
    $this->post(route('services.store'), followupServiceData())->assertSessionHasNoErrors();
    $service = ServiceType::where('code', 'INSTITUSI')->sole();
    expect($service->division_id)->toBeNull();
    expect($service->is_active)->toBeFalse();
    $this->post(route('services.lifecycle', [$service, 'reactivate']))->assertSessionHasNoErrors();
    $this->get(route('public.service', $service->slug))->assertOk()->assertSee('Informasi resmi')->assertSee('Isi permohonan')->assertSee('LPKA / tingkat lembaga');
    $this->put(route('services.update', $service), followupServiceData(['description' => 'Deskripsi baru dari administrator', 'external_cta_label' => 'Daftar sekarang', 'is_public' => false]))->assertSessionHasNoErrors();
    $this->get(route('public.service', $service->slug))->assertNotFound();
    expect(app(KnowledgeCatalog::class)->resolve('service', $service->id))->toBeNull();
    $this->get(route('services.edit', $service))->assertOk()->assertSee('Deskripsi baru dari administrator')->assertSee('Tidak ditampilkan di katalog publik.');
});

test('service archive deactivate restore and dependency free deletion retain audit', function () {
    $service = ServiceType::factory()->create(['submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.test']);
    $this->actingAs($this->admin);
    foreach (['deactivate', 'reactivate', 'archive'] as $operation) {
        $this->post(route('services.lifecycle', [$service, $operation]))->assertSessionHasNoErrors();
    }
    expect($service->fresh()->archived_at)->not->toBeNull()->and($service->fresh()->is_active)->toBeFalse();
    $this->get(route('public.service', $service->slug))->assertNotFound();
    $this->post(route('services.lifecycle', [$service, 'reactivate']))->assertSessionHasNoErrors();
    expect($service->fresh()->archived_at)->toBeNull()->and($service->fresh()->is_active)->toBeTrue();
    $auditIds = AuditLog::pluck('id')->all();
    $this->post(route('services.lifecycle', [$service, 'delete']), ['confirm_change' => 1])->assertSessionHasNoErrors();
    expect(ServiceType::find($service->id))->toBeNull()->and(AuditLog::whereIn('id', $auditIds)->count())->toBe(count($auditIds));
    expect(AuditLog::where('event', 'SERVICE_CONFIGURATION_DELETED')->exists())->toBeTrue();
});

test('historical services cannot be deleted and ownership edits preserve snapshots', function () {
    $service = ServiceType::factory()->create();
    $submission = Submission::factory()->create(['service_type_id' => $service->id, 'division_id' => $service->division_id]);
    $snapshot = $submission->division_id;
    $this->actingAs($this->admin)->post(route('services.lifecycle', [$service, 'delete']), ['confirm_change' => 1])->assertSessionHasErrors('service');
    $service->update(['division_id' => null]);
    $this->post(route('services.lifecycle', [$service, 'archive']))->assertSessionHasNoErrors();
    expect($submission->fresh()->division_id)->toBe($snapshot)->and($submission->fresh()->serviceType->id)->toBe($service->id);
});

test('archived service cannot bypass readiness through metadata edit', function () {
    $service = ServiceType::factory()->create();
    app(ChangeServiceLifecycleAction::class)->execute($this->admin, $service, 'archive');
    $this->actingAs($this->admin)->post(route('services.lifecycle', [$service, 'reactivate']))->assertSessionHasErrors('service');
    $this->put(route('services.update', $service), followupServiceData(['code' => $service->code, 'slug' => $service->slug, 'is_active' => true]))->assertSessionHasErrors('is_active');
    expect($service->fresh()->archived_at)->not->toBeNull();
});

test('unified setup creates sk and institution correspondence without reviving LPJ', function () {
    $division = Division::factory()->create();
    $options = ['lpj_division' => $division->code, 'lpj_workflow' => 'division', 'sk_division' => $division->code, 'sk_workflow' => 'head', 'sk_requirement' => 'Permohonan SK resmi', 'correspondence_institution' => true];
    $this->actingAs($this->admin)->post(route('services.operational-setup.store'), $options)->assertRedirect(route('services.index'))->assertSessionHasNoErrors();
    $letter = ServiceType::where('form_profile', 'CORRESPONDENCE')->sole();
    expect($letter->division_id)->toBeNull()->and($letter->workflowSteps()->count())->toBe(0)->and($letter->requirements()->count())->toBe(1);
    $this->get(route('public.service', $letter->slug))->assertOk()->assertSee(route('public.letter-create'), false);
    $this->post(route('services.operational-setup.store'), $options)->assertSessionHasNoErrors();
    expect(ServiceType::count())->toBe(2);
    expect(ServiceType::where('form_profile', 'LPJ')->exists())->toBeFalse();
    foreach (['ORMAWA_SK'] as $profile) {
        $service = ServiceType::where('form_profile', $profile)->sole();
        $this->get(route('services.edit', $service))->assertOk()->assertSee('Persyaratan dokumen')->assertSee('Alur Persetujuan');
    }
});

test('institution services cannot route to unowned division authority or become confidential', function () {
    $service = ServiceType::factory()->create(['division_id' => null]);
    expect(fn () => $service->workflowSteps()->create(['step_order' => 1, 'role_key' => 'kepala_bagian', 'name' => 'Bagian']))->toThrow(ValidationException::class);
    expect(fn () => $service->update(['is_confidential' => true]))->toThrow(ValidationException::class);
});

test('service lifecycle authorization denies other roles even with management permission', function (string $role) {
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null])->assignRole($role)->givePermissionTo('manage-services');
    $service = ServiceType::factory()->create();
    $this->actingAs($actor)->post(route('services.lifecycle', [$service, 'archive']))->assertForbidden();
    expect($service->fresh()->archived_at)->toBeNull();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('institution letter supports private guest authenticated intake and admin completion without head approval', function (bool $authenticated) {
    followupLetter();
    if ($authenticated) {
        $this->actingAs(User::factory()->create()->assignRole('mahasiswa'));
    }
    $this->post(route('public.letter-store'), followupLetterData() + ['file' => followupPdf(13 * 1024 * 1024)])->assertSessionHasNoErrors()->assertRedirect(route('public.letter-receipt'));
    $receipt = session('letter_receipt');
    $root = Submission::where('form_profile', 'CORRESPONDENCE')->sole();
    expect($root->division_id)->toBeNull()->and($root->files()->count())->toBe(1);
    $letter = $root->letterDetail;
    $this->actingAs($this->admin)->get(route('correspondence.show', $letter))->assertOk();
    foreach (['verify', 'process', 'handle', 'complete'] as $operation) {
        $this->post(route('correspondence.update', [$letter, $operation]), $operation === 'handle' ? ['processing_note' => 'Penanganan privat'] : [])->assertSessionHasNoErrors();
    }
    expect($root->fresh()->status)->toBe('COMPLETED')->and($root->approvals()->count())->toBe(0)->and($letter->fresh()->handled_at)->not->toBeNull();
    $this->post(route('public.letter-track'), ['tracking_code' => $root->tracking_code, 'receipt_secret' => $receipt['receipt_secret']])->assertOk()->assertSee('SELESAI')->assertDontSee('Penanganan privat');
})->with([false, true]);

test('institution letter disposition retains exact recipient restrictions', function () {
    followupLetter();
    $receipt = app(ReceiveLetterAction::class)->execute(followupLetterData(), followupPdf());
    $letter = Submission::where('tracking_code', $receipt->trackingCode)->sole()->letterDetail;
    $head = User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole('kepala_bagian');
    expect(Gate::forUser($head)->allows('view', $letter))->toBeFalse();
    app(UpdateLetterAction::class)->execute($letter, $this->admin, 'verify');
    app(DisposeLetterAction::class)->execute($letter, $this->admin, ['recipient_id' => $head->id]);
    $letter = $letter->fresh();
    expect(Gate::forUser($head)->allows('process', $letter))->toBeTrue()->and(Gate::forUser($this->admin)->allows('process', $letter))->toBeFalse();
    $other = User::factory()->create(['division_id' => $head->division_id])->assignRole('kepala_bagian');
    $this->actingAs($other)->get(route('correspondence.show', $letter))->assertForbidden();
});

test('letter upload rejects oversized malformed and spoofed pdf while keeping normal text input', function (string $mode) {
    followupLetter();
    $file = match ($mode) {
        'large' => followupPdf(21 * 1024 * 1024),
        'spoof' => UploadedFile::fake()->image('letter.pdf'),
        default => UploadedFile::fake()->createWithContent('letter.pdf', '<?php echo "unsafe";'),
    };
    $this->from(route('public.letter-create'))->post(route('public.letter-store'), followupLetterData() + ['file' => $file])->assertSessionHasErrors('file')->assertSessionHas('_old_input.subject', 'Surat untuk LPKA');
    expect(Submission::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toBe([]);
})->with(['large', 'spoof', 'invalid']);

test('oversized request gets safe html and json 413 without debug trace', function (bool $json) {
    config(['app.debug' => true]);
    $headers = $json ? ['Accept' => 'application/json'] : [];
    $response = $this->withHeaders($headers)->call('POST', route('public.letter-store'), server: ['CONTENT_LENGTH' => 1024 * 1024 * 1024, 'HTTP_ACCEPT' => $json ? 'application/json' : 'text/html']);
    $response->assertStatus(413)->assertDontSee('PostTooLargeException')->assertDontSee('Stack trace')->assertHeader('X-Content-Type-Options', 'nosniff');
    $json ? $response->assertJsonStructure(['message']) : $response->assertSee('Unggahan belum dapat diterima');
})->with([false, true]);

test('authorized news and ormawa image uploads have actual byte responses previews and responsive owner pages', function (string $section) {
    $field = $section === 'news' ? 'thumbnail' : 'logo';
    $kind = $section === 'news' ? 'post' : 'ormawa';
    $file = UploadedFile::fake()->image('official.png', 160, 120);
    $hash = hash_file('sha256', $file->getPathname());
    $data = followupMediaData($section);
    $this->actingAs($this->admin)->post(route('public-content.store', $section), $data + [$field => $file])->assertSessionHasNoErrors();
    $record = $section === 'news' ? Post::sole() : Ormawa::sole();
    $path = $record->getAttribute($field);
    expect($path)->toMatch('/^media\/[a-f0-9]{40}\.png$/');
    Storage::disk('public_media')->assertExists($path);
    $this->get(route('public-content.edit', [$section, $record->id]))->assertOk()->assertSee(route('public-content.media-preview', [$section, $record->id, $field], false), false)->assertSee('Gambar tersimpan dan dapat dibaca.');
    $preview = $this->get(route('public-content.media-preview', [$section, $record->id, $field]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    expect(hash_file('sha256', $preview->baseResponse->getFile()->getPathname()))->toBe($hash);
    $this->get(route($section === 'news' ? 'public.news' : 'public.ormawas'))->assertOk()->assertSee(route('public.image', [$kind, $record->slug], false), false);
    $this->get(route($section === 'news' ? 'public.article' : 'public.ormawa', $record->slug))->assertOk()->assertSee(route('public.image', [$kind, $record->slug], false), false);
    $image = $this->get(route('public.image', [$kind, $record->slug]))->assertOk()->assertHeader('Content-Type', 'image/png');
    expect(hash_file('sha256', $image->baseResponse->getFile()->getPathname()))->toBe($hash);
    $this->put(route('public-content.update', [$section, $record->id]), $data)->assertSessionHasNoErrors();
    expect($record->fresh()->getAttribute($field))->toBe($path);
    Storage::disk('public_media')->assertExists($path);
})->with(['news', 'ormawas']);

test('unpublished media has authorized admin preview and no public access', function (string $section) {
    $field = $section === 'news' ? 'thumbnail' : 'logo';
    $data = followupMediaData($section, $section === 'news' ? ['status' => 'DRAFT', 'published_at' => null] : ['is_active' => false]);
    $this->actingAs($this->admin)->post(route('public-content.store', $section), $data + [$field => UploadedFile::fake()->image('private.png')])->assertSessionHasNoErrors();
    $record = $section === 'news' ? Post::sole() : Ormawa::sole();
    $this->get(route('public-content.media-preview', [$section, $record->id, $field]))->assertOk();
    $this->get(route('public.image', [$section === 'news' ? 'post' : 'ormawa', $record->slug]))->assertNotFound();
    auth()->logout();
    $this->get(route('public-content.media-preview', [$section, $record->id, $field]))->assertRedirect(route('login'));
})->with(['news', 'ormawas']);

test('image repair explicitly reuses preserved unassigned bytes without copying or publication bypass', function () {
    $file = UploadedFile::fake()->image('retained.png');
    Storage::disk('public_media')->put('media/retained.png', file_get_contents($file->getPathname()));
    $token = hash('sha256', 'media/retained.png');
    $this->actingAs($this->admin)->get(route('public-content.create', 'news'))->assertOk()->assertSee($token);
    $this->get(route('public-content.media-recovery', $token))->assertOk();
    $this->post(route('public-content.store', 'news'), followupMediaData('news', ['reuse_thumbnail' => $token, 'status' => 'DRAFT', 'published_at' => null]))->assertSessionHasNoErrors();
    $post = Post::sole();
    expect($post->thumbnail)->toBe('media/retained.png')->and(Storage::disk('public_media')->allFiles())->toBe(['media/retained.png']);
    $this->get(route('public.image', ['post', $post->slug]))->assertNotFound();
    $post->delete();
    expect(app(PublicMedia::class)->recoverable())->toBe([]);
    Storage::disk('public_media')->assertExists('media/retained.png');
});

test('legacy same disk image reference works missing media falls back and private pdf references fail closed', function (string $reference) {
    $file = UploadedFile::fake()->image('legacy.png');
    Storage::disk('public_media')->put('media/legacy.png', file_get_contents($file->getPathname()));
    Storage::disk('public_media')->put('media/private.png', '%PDF-1.4 private');
    Storage::disk('submissions')->put('private.pdf', '%PDF-1.4 private');
    $post = Post::create(followupMediaData('news') + ['thumbnail' => $reference, 'author_id' => $this->admin->id]);
    $valid = $reference === 'public-media/media/legacy.png';
    $response = $this->get(route('public.image', ['post', $post->slug]));
    $valid ? $response->assertOk() : $response->assertNotFound();
    if (! $valid) {
        $this->get(route('public.article', $post->slug))->assertOk()->assertSee('Gambar belum tersedia');
    }
    Storage::disk('public_media')->assertExists('media/legacy.png');
    $this->get('/storage/private.pdf')->assertForbidden();
})->with(['public-media/media/legacy.png', 'media/missing.png', '../submissions/private.pdf', 'media/private.png', 'media/private.pdf']);

test('unauthorized users cannot upload edit preview or reuse media even with direct settings permissions', function (string $role) {
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null])->assignRole($role)->givePermissionTo(['manage-news', 'manage-settings']);
    $post = Post::create(followupMediaData('news') + ['author_id' => $this->admin->id]);
    $this->actingAs($actor)->put(route('public-content.update', ['news', $post->id]), [])->assertForbidden();
    $this->get(route('public-content.media-preview', ['news', $post->id, 'thumbnail']))->assertForbidden();
    $this->get(route('public-content.media-recovery', str_repeat('a', 64)))->assertForbidden();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);
