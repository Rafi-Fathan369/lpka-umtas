<?php

use App\Models\Division;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public_media');
});

function studentDetailDom(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

it('makes every named service card one semantic link to its own authenticated detail even without a form', function (string $name, string $code) {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $service = ServiceType::factory()->create(['name' => $name, 'code' => $code, 'description' => 'Informasi resmi '.$name]);
    $response = $this->actingAs($student)->get(route('student-services.index'))->assertOk();
    $dom = studentDetailDom($response->getContent());
    $card = $dom->query('//article[@id="layanan-'.$service->id.'"]')->item(0);
    $link = $dom->query('./a', $card)->item(0);
    expect($link)->not->toBeNull()->and($link->getAttribute('href'))->toBe(route('student-services.show', $service->slug))
        ->and($link->getAttribute('aria-label'))->toBe('Lihat detail '.$name)
        ->and($dom->query('.//a', $card)->length)->toBe(1)
        ->and($dom->query('.//a//a|.//a//button', $card)->length)->toBe(0)
        ->and($dom->query('.//span[contains(@class,"student-service-detail-link")]', $link)->item(0)->textContent)->toContain('Lihat Detail');
    $detail = $this->get($link->getAttribute('href'))->assertOk()->assertViewIs('dashboards.student-service-detail')
        ->assertSee($name)->assertSee('Informasi resmi '.$name)->assertSee('Layanan internal sedang dikonfigurasi.')->assertDontSee('Buka Formulir');
    $detail->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $detailDom = studentDetailDom($detail->getContent());
    expect($detailDom->query('//*[@data-flux-sidebar]')->length)->toBe(1)
        ->and($detailDom->query('//header[contains(@class,"dashboard-topbar")]')->length)->toBe(1)
        ->and($detailDom->query('//h1')->length)->toBe(1)
        ->and($detailDom->query('//h1')->item(0)->textContent)->toBe($name)
        ->and($detailDom->query('//*[@aria-label="Menu mahasiswa"]//a[@href="'.route('student-services.index').'"][@aria-current="page"]')->length)->toBe(1)
        ->and($detailDom->query('//footer/a[@href="'.route('student-services.index').'"]')->item(0)->textContent)->toBe('Kembali ke Layanan');
})->with([['P2MW', 'P2MW'], ['PKM', 'PKM'], ['SK Kepengurusan ORMAWA', 'SK_ORMAWA'], ['Surat', 'SURAT']]);

it('reuses the exact public image resolver and reflects real administrator photo replacement without copying files', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $student = User::factory()->create()->assignRole('mahasiswa');
    $service = ServiceType::factory()->create(['name' => 'P2MW']);
    $this->actingAs($admin)->post(route('services.photo.update', $service), ['photo' => UploadedFile::fake()->image('first.jpg', 30, 20), 'photo_alt' => 'Kegiatan resmi pertama', 'photo_x' => 65, 'photo_y' => 30, 'photo_shade' => 20])->assertSessionHasNoErrors()->assertRedirect();
    $first = $service->fresh()->photo_path;
    $url = route('public.image', ['service', $service->slug]);
    $response = $this->actingAs($student)->get(route('student-services.index'))->assertOk()->assertSee('Kegiatan resmi pertama');
    $dom = studentDetailDom($response->getContent());
    $img = $dom->query('//article[@id="layanan-'.$service->id.'"]//img')->item(0);
    expect($img->getAttribute('src'))->toBe($url)->and($img->getAttribute('alt'))->toBe('Kegiatan resmi pertama')->and($img->getAttribute('loading'))->toBe('lazy');
    $this->get(route('student-services.show', $service->slug))->assertOk()->assertSee($url, false)->assertSee('--service-photo-x: 65%', false)->assertDontSee($first, false);
    $publicDom = studentDetailDom($this->get(route('public.service', $service->slug))->assertOk()->getContent());
    expect($publicDom->query('//div[contains(@class,"service-record-media")]/img')->item(0)->getAttribute('src'))->toBe($img->getAttribute('src'));
    $firstImage = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    expect($firstImage->headers->get('Cache-Control'))->toContain('no-cache');
    $this->actingAs($admin)->post(route('services.photo.update', $service), ['photo' => UploadedFile::fake()->image('replacement.png', 40, 25), 'photo_alt' => 'Kegiatan resmi terbaru', 'photo_x' => 20, 'photo_y' => 75, 'photo_shade' => 10])->assertSessionHasNoErrors();
    $second = $service->fresh()->photo_path;
    expect($second)->not->toBe($first);
    $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertSee('Kegiatan resmi terbaru')->assertDontSee('Kegiatan resmi pertama');
    $this->get(route('student-services.index'))->assertOk()->assertSee('Kegiatan resmi terbaru')->assertSee($url, false);
    $this->get(route('student-services.show', $service->slug))->assertOk()->assertSee('Kegiatan resmi terbaru')->assertSee('--service-photo-y: 75%', false);
    $image = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    expect($image->baseResponse->getFile()->getPathname())->toBe(Storage::disk('public_media')->path($second))
        ->and(Storage::disk('public_media')->allFiles())->toHaveCount(2);
    Storage::disk('public_media')->assertExists($first)->assertExists($second);
});

it('uses the same honest visual fallback for absent missing or unsafe image references', function (?string $reference) {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $service = ServiceType::factory()->create();
    DB::table('service_types')->where('id', $service->id)->update(['photo_path' => $reference]);
    $response = $this->actingAs($student)->get(route('student-services.index'))->assertOk();
    $dom = studentDetailDom($response->getContent());
    expect($dom->query('//article[@id="layanan-'.$service->id.'"]//svg[contains(@class,"service-visual-art")]')->length)->toBe(1)
        ->and($dom->query('//article[@id="layanan-'.$service->id.'"]//img')->length)->toBe(0);
    $this->get(route('student-services.show', $service->slug))->assertOk()->assertSee('service-visual-art')->assertDontSee(route('public.image', ['service', $service->slug]), false);
    $this->get(route('public.service', $service->slug))->assertOk()->assertSee('service-visual-art');
})->with([null, 'media/missing.jpg', '../private/secret.pdf']);

it('shows full current published metadata and all requirements while keeping private workflow instructions out', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $description = str_repeat('Deskripsi resmi layanan yang lengkap. ', 12);
    $service = ServiceType::factory()->create(['description' => $description]);
    $requirement = ServiceRequirement::factory()->for($service)->create(['name' => 'Berkas pendukung resmi', 'description' => 'Petunjuk dokumen dari pengelola', 'is_required' => false, 'allowed_extensions' => ['pdf'], 'max_size_mb' => 5]);
    $service->workflowSteps()->create(['role_key' => 'super_admin', 'step_order' => 1, 'name' => 'PRIVATE-REVIEW-STEP', 'description' => 'PRIVATE-INTERNAL-NOTE', 'is_required' => true]);
    $this->actingAs($student)->get(route('student-services.show', $service->slug))->assertOk()->assertSee($description)->assertSee($requirement->name)
        ->assertSee($requirement->description)->assertSee('Opsional')->assertSee('PDF')->assertSee('5.00 MB')->assertDontSee('PRIVATE-');
    $this->get(route('public.service', $service->slug))->assertOk()->assertSee($description)->assertSee($requirement->name)->assertSee($requirement->description);
    $division = Division::factory()->create(['name' => 'Pengelola resmi terbaru']);
    $service->update(['name' => 'Nama layanan terbaru', 'description' => 'Deskripsi terbaru <script>alert(1)</script>', 'division_id' => $division->id, 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.org/latest?ref=lpka']);
    $requirement->update(['name' => 'Dokumen terbaru', 'description' => 'Persyaratan terbaru']);
    $this->get(route('student-services.index'))->assertOk()->assertSee('Nama layanan terbaru')->assertSee($division->name)->assertDontSee($requirement->name);
    $detail = $this->get(route('student-services.show', $service->slug))->assertOk()->assertSee('Nama layanan terbaru')->assertSee('Deskripsi terbaru &lt;script&gt;', false)
        ->assertSee('Dokumen terbaru')->assertSee('Persyaratan terbaru')->assertDontSee('<script>alert(1)</script>', false);
    $this->get(route('public.service', $service->slug))->assertOk()->assertSee('Nama layanan terbaru')->assertSee('Deskripsi terbaru &lt;script&gt;', false);
    $dom = studentDetailDom($detail->getContent());
    $link = $dom->query('//a[@href="'.$service->external_url.'"]')->item(0);
    expect($link->getAttribute('target'))->toBe('_blank')->and($link->getAttribute('rel'))->toBe('noopener noreferrer')->and($link->hasAttribute('wire:navigate'))->toBeFalse();
});

it('fails closed for inactive unpublished archived or inactive division service details', function (string $state) {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $attributes = match ($state) {
        'inactive' => ['is_active' => false], 'private' => ['is_public' => false], 'archived' => ['is_active' => false, 'archived_at' => now()],
        default => ['division_id' => Division::factory()->create(['is_active' => false])->id],
    };
    $service = ServiceType::factory()->create(['name' => 'PRIVATE-HIDDEN-SERVICE', ...$attributes]);
    $this->actingAs($student)->get(route('student-services.index'))->assertOk()->assertDontSee('PRIVATE-HIDDEN-SERVICE');
    $this->get(route('student-services.show', $service->slug))->assertNotFound();
    $this->get(route('public.service', $service->slug))->assertNotFound();
})->with(['inactive', 'private', 'archived', 'inactive-division']);

it('does not let query parameters switch the bound service or override its external destination', function () {
    $student = User::factory()->create(['nim' => 'PRIVATE-STUDENT-IDENTITY'])->assignRole('mahasiswa');
    $service = ServiceType::factory()->create(['name' => 'Layanan resmi', 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.org/official']);
    $private = ServiceType::factory()->create(['name' => 'PRIVATE-NOT-PUBLISHED', 'is_public' => false]);
    $page = $this->actingAs($student)->get(route('student-services.show', ['slug' => $service->slug, 'service_type_id' => $private->id, 'redirect' => 'https://example.org/forged', 'external_url' => 'javascript:alert(1)']))->assertOk()
        ->assertDontSee($private->name)->assertDontSee('https://example.org/forged', false)->assertDontSee('javascript:alert(1)', false);
    expect($page->viewData('service')->id)->toBe($service->id);
    $dom = studentDetailDom($page->getContent());
    expect($dom->query('//a[@href="'.$service->external_url.'"]')->length)->toBe(1);
    $this->get(route('student-services.show', 'not-a-real-service'))->assertNotFound();
});
