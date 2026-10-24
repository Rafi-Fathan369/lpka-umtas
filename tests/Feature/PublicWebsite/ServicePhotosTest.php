<?php

use App\Actions\Services\SaveServicePhotoAction;
use App\Models\Division;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\PublicWebsite\PublicMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public_media');
});

function servicePhotoValues(array $extra = []): array
{
    return $extra + ['photo_x' => 70, 'photo_y' => 25, 'photo_shade' => 40, 'photo_alt' => 'Foto kegiatan resmi yang diunggah pengelola'];
}

function servicePhotoAdmin(): User
{
    return User::factory()->create()->assignRole('super_admin');
}

test('admin uploads replaces removes and previews a service photo without changing service business configuration', function () {
    $service = ServiceType::factory()->create();
    $before = $service->fresh()->only(['name', 'code', 'description', 'division_id', 'submission_method', 'form_profile', 'is_active', 'proposal_lpj_enabled']);
    $this->actingAs(servicePhotoAdmin())->post(route('services.photo.update', $service), servicePhotoValues(['photo' => UploadedFile::fake()->image('campus.jpg')]))->assertRedirect()->assertSessionHasNoErrors();
    $first = $service->fresh()->photo_path;
    Storage::disk('public_media')->assertExists($first);
    expect($first)->toMatch('~^media/[A-Za-z0-9]{40}\.jpg$~')->and($service->fresh()->photo_x)->toBe(70)->and($service->fresh()->photo_shade)->toBe(40);
    $this->get(route('services.edit', $service))->assertOk()->assertSee('Preview Kartu')->assertSee('Preview Hero')->assertSee('name="photo"', false);
    $this->get(route('services.photo.preview', $service))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $this->post(route('services.photo.update', $service), servicePhotoValues(['photo' => UploadedFile::fake()->image('replacement.png')]))->assertSessionHasNoErrors();
    $second = $service->fresh()->photo_path;
    expect($second)->not->toBe($first)->and($service->fresh()->only(array_keys($before)))->toBe($before);
    Storage::disk('public_media')->assertExists($first)->assertExists($second);
    $this->post(route('services.photo.update', $service), servicePhotoValues(['remove_photo' => true]))->assertSessionHasNoErrors();
    expect($service->fresh()->photo_path)->toBeNull();
    Storage::disk('public_media')->assertExists($second);
    $this->get(route('public.service', $service->slug))->assertOk()->assertSee('service-visual-art');
});

test('service photo supports each image format', function (string $extension) {
    $service = ServiceType::factory()->create();
    $this->actingAs(servicePhotoAdmin())->post(route('services.photo.update', $service), servicePhotoValues(['photo' => UploadedFile::fake()->image('photo.'.$extension)]))->assertSessionHasNoErrors();
    $this->get(route('public.image', ['service', $service->slug]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
})->with(['jpg', 'png', 'webp']);

test('service photo rejects oversized fake unsupported images missing alt and forged paths', function (string $kind) {
    $service = ServiceType::factory()->create();
    $data = servicePhotoValues();
    $error = 'photo';
    switch ($kind) {
        case 'size': $data['photo'] = UploadedFile::fake()->image('large.jpg')->size(5121);
            break;
        case 'fake': $data['photo'] = UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo 1;');
            break;
        case 'gif': $data['photo'] = UploadedFile::fake()->image('wrong.gif');
            break;
        case 'svg': $data['photo'] = UploadedFile::fake()->createWithContent('wrong.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
            break;
        case 'alt': $data['photo'] = UploadedFile::fake()->image('real.jpg');
            $data['photo_alt'] = '';
            $error = 'photo_alt';
            break;
        case 'path': $data['photo_path'] = '../private/document.pdf';
            $error = 'photo_path';
            break;
        case 'shade': $data['photo_shade'] = 71;
            $error = 'photo_shade';
            break;
    }
    $this->actingAs(servicePhotoAdmin())->post(route('services.photo.update', $service), $data)->assertSessionHasErrors($error);
    expect($service->fresh()->photo_path)->toBeNull()->and(Storage::disk('public_media')->allFiles('media'))->toBe([]);
})->with(['size', 'fake', 'gif', 'svg', 'alt', 'path', 'shade']);

test('only an active verified authorized service administrator can upload or preview', function (string $actor) {
    $service = ServiceType::factory()->create();
    if ($actor !== 'guest') {
        $user = User::factory()->create(['division_id' => $actor === 'kepala_bagian' ? Division::factory()->create()->id : null])->assignRole(in_array($actor, ['revoked', 'unverified', 'inactive'], true) ? 'super_admin' : $actor);
        if ($actor === 'revoked') {
            $user->revokePermissionTo('manage-services');
        }
        if ($actor === 'revoked') {
            $user->roles->first()->revokePermissionTo('manage-services');
        }
        if ($actor === 'unverified') {
            $user->forceFill(['email_verified_at' => null])->save();
        }
        if ($actor === 'inactive') {
            $user->forceFill(['is_active' => false])->save();
        }
        $this->actingAs($user);
    }
    $response = $this->post(route('services.photo.update', $service), servicePhotoValues(['photo' => UploadedFile::fake()->image('forbidden.jpg')]));
    if (in_array($actor, ['guest', 'unverified'], true)) {
        $response->assertRedirect();
    } else {
        $response->assertForbidden();
    }
    $preview = $this->get(route('services.photo.preview', $service));
    if (in_array($actor, ['guest', 'unverified'], true)) {
        $preview->assertRedirect();
    } else {
        $preview->assertForbidden();
    }
    expect($service->fresh()->photo_path)->toBeNull();
})->with(['guest', 'mahasiswa', 'kepala_bagian', 'kepala_lpka', 'revoked', 'unverified', 'inactive']);

test('photo remains hidden for inactive and nonpublic services and is not considered orphaned CMS media', function () {
    $service = ServiceType::factory()->create();
    $this->actingAs(servicePhotoAdmin())->post(route('services.photo.update', $service), servicePhotoValues(['photo' => UploadedFile::fake()->image('private.jpg')]))->assertSessionHasNoErrors();
    $path = $service->fresh()->photo_path;
    expect(app(PublicMedia::class)->recoverable())->not->toHaveKey(hash('sha256', $path));
    $service->update(['is_public' => false]);
    $this->get(route('public.image', ['service', $service->slug]))->assertNotFound();
    $this->get(route('services.photo.preview', $service))->assertOk();
    $service->update(['is_public' => true, 'is_active' => false]);
    $this->get(route('public.image', ['service', $service->slug]))->assertNotFound();
});

test('failed audit keeps previous service photo and removes only the new file', function () {
    $service = ServiceType::factory()->create();
    $admin = servicePhotoAdmin();
    $this->actingAs($admin)->post(route('services.photo.update', $service), servicePhotoValues(['photo' => UploadedFile::fake()->image('old.jpg')]));
    $old = $service->fresh()->photo_path;
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('Controlled photo audit failure'));
    expect(fn () => app(SaveServicePhotoAction::class)->execute($admin, $service, servicePhotoValues(), UploadedFile::fake()->image('new.jpg')))->toThrow(RuntimeException::class, 'Controlled photo audit failure');
    expect($service->fresh()->photo_path)->toBe($old)->and(Storage::disk('public_media')->allFiles('media'))->toBe([$old]);
});

test('detail cards photo crop and audience render without raw Blade or a dashboard substitute', function () {
    $service = ServiceType::factory()->create();
    ServiceWorkflowStep::factory()->for($service)->create();
    ServiceRequirement::factory()->for($service)->create();
    $this->actingAs(servicePhotoAdmin())->post(route('services.photo.update', $service), servicePhotoValues(['photo' => UploadedFile::fake()->image('public.jpg')]));
    auth()->logout();
    foreach (['public.services' => [], 'public.service' => [$service->slug]] as $route => $parameters) {
        $response = $this->get(route($route, $parameters))->assertOk()->assertSee(route('public.image', ['service', $service->slug]), false)->assertSee('Untuk Mahasiswa UMTAS')
            ->assertDontSee('@else')->assertDontSee('@endif')->assertDontSee('Buka dashboard');
        $response->assertSee('--service-photo-x: 70%', false)->assertSee('--service-photo-shade: 0.4', false);
    }
    $destination = route('submissions.create', ['service_type_id' => $service->id]);
    $this->get(route('public.service', $service->slug))->assertSee('Masuk untuk Mengajukan')->assertSee($destination, false);
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->get(route('public.service', $service->slug))->assertSee('Ajukan Sekarang');
});

test('explicit external method takes priority over legacy LPJ links and correspondence metadata', function () {
    $lpj = ServiceType::factory()->create(['form_profile' => 'LPJ', 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.test/official-lpj']);
    ServiceRequirement::factory()->for($lpj)->create(['allowed_extensions' => ['pdf'], 'max_size_mb' => 20]);
    $proposal = ServiceType::factory()->create();
    DB::table('service_types')->where('id', $proposal->id)->update(['lpj_service_type_id' => $lpj->id]);
    DB::table('service_types')->where('id', $lpj->id)->update(['form_profile' => 'CORRESPONDENCE', 'allow_guest' => true]);
    $this->get(route('public.service', $lpj->slug))->assertOk()->assertSee($lpj->external_url)->assertDontSee('Kirim Surat')->assertDontSee(route('guest-submissions.create', ['service_type_id' => $lpj->id]), false);
});

test('every service audience renders as a human sentence without raw directives', function (array $attributes, string $audience) {
    $service = ServiceType::factory()->create($attributes);
    $this->get(route('public.service', $service->slug))->assertOk()->assertSee($audience)->assertDontSee('@else')->assertDontSee('@if(')->assertDontSee('@endif');
})->with([
    [['allow_guest' => false], 'Untuk Mahasiswa UMTAS'],
    [['allow_guest' => true], 'Terbuka untuk Umum'],
    [['submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://example.edu/form'], 'Menggunakan Formulir Eksternal'],
    [['form_profile' => 'CORRESPONDENCE', 'allow_guest' => true], 'Terbuka untuk Umum'],
    [['form_profile' => 'LPJ'], 'Untuk Mahasiswa UMTAS'],
]);
