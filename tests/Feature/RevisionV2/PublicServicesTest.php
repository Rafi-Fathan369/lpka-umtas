<?php

use App\Actions\Services\SetupRevisionV2ServicesAction;
use App\Models\Division;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\PublicWebsite\ServiceIntakeAvailability;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\ServiceMasterSeeder;

beforeEach(function () {
    $this->seed([DivisionSeeder::class, ServiceMasterSeeder::class]);
    $this->admin = User::factory()->create()->assignRole('super_admin');
});

test('administrator operational setup screen applies explicit choices through the existing master domain', function () {
    $this->actingAs($this->admin)->get(route('services.operational-setup'))->assertRedirect(route('services.index'));
    $this->get(route('services.index'))->assertOk()->assertSee('Konfigurasi profil khusus')->assertSee(route('services.profiles.create', 'lpj'), false);
    $this->get(route('services.profiles.create', 'lpj'))->assertOk()->assertSee('Bagian penanggung jawab')->assertSee('Pilih alur resmi');
    $this->post(route('services.operational-setup.store'), ['lpj_division' => 'PMB', 'lpj_workflow' => 'division', 'sk_division' => 'PMB', 'sk_workflow' => 'head', 'sk_requirement' => 'Permohonan pengesahan', 'correspondence_division' => 'PMB'])->assertRedirect(route('services.index'))->assertSessionHasNoErrors();
    expect(ServiceType::where('form_profile', 'CORRESPONDENCE')->sole()->requirements()->count())->toBe(1);
    $this->get(route('services.index'))->assertOk()->assertSee('Siap menerima pengajuan')->assertSee('PINJAM dinonaktifkan; seluruh riwayat dipertahankan.');
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->post(route('services.operational-setup.store'), [])->assertForbidden();
});

test('v2 setup activates explicitly configured profiles and preserves repeated administrator edits', function () {
    $options = ['lpj_division' => 'PMB', 'lpj_workflow' => 'division', 'sk_division' => 'PMB', 'sk_workflow' => 'head', 'sk_requirement' => 'Permohonan SK', 'correspondence_division' => 'PMB'];
    app(SetupRevisionV2ServicesAction::class)->execute($this->admin, $options);
    expect(ServiceType::where('code', 'PINJAM')->sole()->is_active)->toBeFalse();
    foreach (['LPJ', 'SK_ORMAWA', 'SURAT'] as $code) {
        expect(app(ServiceIntakeAvailability::class)->ready(ServiceType::where('code', $code)->sole()))->toBeTrue();
    }
    $lpj = ServiceType::where('code', 'LPJ')->sole();
    expect($lpj->requirements->count())->toBe(1)->and($lpj->requirements->first()->allowed_extensions)->toBe(['pdf'])
        ->and($lpj->workflowSteps->pluck('role_key')->all())->toBe(['super_admin', 'kepala_bagian']);
    expect(ServiceType::where('code', 'SK_ORMAWA')->sole()->workflowSteps->pluck('role_key')->all())->toBe(['super_admin', 'kepala_bagian', 'kepala_lpka']);
    $lpj->update(['name' => 'Nama pilihan administrator', 'is_active' => false]);
    app(SetupRevisionV2ServicesAction::class)->execute($this->admin, $options);
    expect($lpj->fresh()->name)->toBe('Nama pilihan administrator')->and($lpj->fresh()->is_active)->toBeFalse()->and(ServiceType::count())->toBe(11);
});

test('missing institutional choices never manufacture operational workflows', function () {
    app(SetupRevisionV2ServicesAction::class)->execute($this->admin, []);
    expect(ServiceType::whereIn('form_profile', ['LPJ', 'ORMAWA_SK', 'CORRESPONDENCE'])->count())->toBe(0);
    $this->get(route('public.letter-create'))->assertOk()->assertSee('Layanan Kirim Surat belum tersedia.');
});

test('prestasi exact editable external cta and retired service preserve historical submissions', function () {
    $prestasi = ServiceType::where('code', 'PREST')->sole();
    $legacy = ServiceType::where('code', 'PINJAM')->sole();
    $historical = Submission::factory()->create(['service_type_id' => $legacy->id, 'division_id' => $legacy->division_id]);
    app(SetupRevisionV2ServicesAction::class)->execute($this->admin, []);
    expect($historical->fresh())->not->toBeNull()->and($prestasi->fresh()->external_url)->toBe(SetupRevisionV2ServicesAction::PRESTASI_URL);
    $this->get(route('public.services'))->assertOk()->assertDontSee($legacy->name);
    $this->get(route('public.service', $prestasi->slug))->assertOk()->assertSee('Isi Formulir Prestasi')->assertSee(e(SetupRevisionV2ServicesAction::PRESTASI_URL), false)->assertSee('rel="noopener noreferrer"', false)->assertDontSee('Ajukan Sekarang');
    $prestasi->refresh()->update(['external_url' => 'https://forms.example.org/new', 'external_cta_label' => 'Pilihan admin']);
    app(SetupRevisionV2ServicesAction::class)->execute($this->admin, []);
    expect($prestasi->fresh()->external_url)->toBe('https://forms.example.org/new');
});

test('unified tracking navigation works for guests and authenticated users without separate public menu entries', function () {
    $this->get(route('home'))->assertOk()->assertDontSee('Cek Status Surat')->assertDontSee('>Kirim Surat</a>', false);
    $this->get(route('guest-submissions.tracking'))->assertOk()->assertSee('Status Pengajuan Layanan')->assertSee('Status Surat Masuk');
    $this->get(route('public.letter-tracking'))->assertOk()->assertSee('Kunci tanda terima')->assertSee('Status Pengajuan Layanan');
    $this->actingAs($this->admin)->get(route('guest-submissions.tracking'))->assertOk();
});

test('correspondence is offered through the existing public service route while incomplete profiles cannot accept intake', function () {
    app(SetupRevisionV2ServicesAction::class)->execute($this->admin, ['correspondence_division' => 'PMB']);
    $letter = ServiceType::where('code', 'SURAT')->sole();
    $this->get(route('public.services'))->assertOk()->assertSee($letter->name);
    $this->get(route('public.service', $letter->slug))->assertOk()->assertSee(route('public.letter-create'), false)->assertDontSee('Ajukan Sekarang');
    $incomplete = ServiceType::factory()->create(['division_id' => Division::where('code', 'PMB')->sole()->id, 'form_profile' => 'LPJ']);
    $this->get(route('public.service', $incomplete->slug))->assertOk()->assertSee('Layanan belum siap')->assertDontSee('Masuk untuk Mengajukan');
});
