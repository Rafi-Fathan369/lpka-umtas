<?php

use App\Livewire\Settings\Security;
use App\Models\Division;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\User;
use Laravel\Fortify\Features;
use Livewire\Livewire;

function mobileRefinementDom(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

test('all four roles share labelled mobile records and preserve actual values and access', function (string $role) {
    $division = Division::factory()->create(['name' => 'Bagian untuk uji tampilan']);
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? $division->id : null])->assignRole($role);
    $service = ServiceType::factory()->create(['division_id' => $division->id, 'name' => 'Layanan uji yang berlabel panjang']);
    $step = $role === 'mahasiswa' ? null : ServiceWorkflowStep::factory()->create(['service_type_id' => $service->id, 'role_key' => $role, 'name' => 'Pemeriksaan sesuai konfigurasi', 'step_order' => 1]);
    $submission = Submission::factory()->create([
        'service_type_id' => $service->id, 'division_id' => $division->id, 'user_id' => $role === 'mahasiswa' ? $actor->id : null,
        'current_workflow_step_id' => $step?->id, 'status' => 'SUBMITTED', 'submitted_at' => now()->subDay(),
        'title' => 'Pengajuan yang diizinkan <script>contoh</script>',
    ]);
    $submission->comments()->create(['visibility' => 'INTERNAL', 'body' => 'Catatan bukan data ringkasan']);
    $foreignService = ServiceType::factory()->create(['division_id' => Division::factory()->create()->id, 'is_confidential' => true]);
    $foreign = Submission::factory()->create(['service_type_id' => $foreignService->id, 'division_id' => $foreignService->division_id, 'status' => 'SUBMITTED', 'submitted_at' => now(), 'title' => 'Identitas yang harus tetap tersembunyi']);
    $response = $this->actingAs($actor)->get(route('dashboard'))->assertOk()
        ->assertDontSee($foreign->title)->assertDontSee($foreign->tracking_code)->assertDontSee('Catatan bukan data ringkasan');
    $dom = mobileRefinementDom($response->getContent());
    expect($dom->query('//meta[@name="viewport"][@content="width=device-width, initial-scale=1.0"]')->length)->toBe(1)
        ->and($dom->query('//header//*[@class="dashboard-header-identity"]')->length)->toBe(1)
        ->and($dom->query('//header//a[@data-website-return][@href="'.route('home').'"][not(@*[name()="wire:navigate"])]')->length)->toBe($role === 'super_admin' ? 0 : 1)
        ->and($dom->query('//*[@data-flux-sidebar]//a[@data-website-return]')->length)->toBe(1);
    $recent = $dom->query('//table[@aria-label="Pengajuan terbaru"]')->item(0);
    if ($role === 'mahasiswa') {
        expect($recent)->toBeNull()
            ->and($dom->query('//*[contains(@class,"student-ach-metrics")]/div')->length)->toBe(4)
            ->and($dom->query('//*[contains(@class,"student-ach-records")]')->length)->toBe(1);
        $response->assertDontSee($submission->title)->assertDontSee($submission->tracking_code);
        $this->get(route('submissions.index'))->assertOk()->assertSee($submission->tracking_code)->assertDontSee($foreign->tracking_code);
        $this->get(route('submissions.show', $foreign))->assertForbidden();

        return;
    }
    expect($recent)->not->toBeNull()
        ->and($dom->query('ancestor::*[contains(@class,"dashboard-table--records")]', $recent)->length)->toBe(1)
        ->and($dom->query('.//tbody/tr/td/a[@href="'.route('submissions.show', $submission).'"]', $recent)->length)->toBe(1)
        ->and($dom->query('.//tbody//time[@datetime="'.$submission->submitted_at->toIso8601String().'"]', $recent)->length)->toBe(1)
        ->and($dom->query('.//tbody//span[@class="dashboard-record-label"]', $recent)->length)->toBeGreaterThan(0)
        ->and($dom->query('.//script', $recent)->length)->toBe(0);
    $metrics = $response->viewData('metrics');
    expect(trim($dom->query('//dl[@aria-label="Ringkasan pengajuan"]/div[1]/dd')->item(0)->textContent))->toBe(number_format($metrics['total'], 0, ',', '.'));
    if ($role === 'mahasiswa') {
        expect($dom->query('//table[@aria-label="Antrean tindakan Anda"]')->length)->toBe(0)
            ->and($dom->query('.//th[normalize-space(.)="Tahap"]', $recent)->length)->toBe(0);
        $this->get(route('submissions.index'))->assertOk()->assertSee($submission->tracking_code)->assertDontSee($foreign->tracking_code);
    } else {
        $queue = $dom->query('//table[@aria-label="Antrean tindakan Anda"]')->item(0);
        expect($queue)->not->toBeNull()
            ->and($dom->query('.//tbody/tr/td/a[@href="'.route('submissions.show', $submission).'"]', $queue)->length)->toBe(1)
            ->and($dom->query('.//tbody//time', $queue)->length)->toBe(1)
            ->and($dom->query('.//tbody/tr/td[@role="cell"]', $queue)->length)->toBe(5);
        $this->get(route('workflow.queue'))->assertOk()->assertSee($step->name)->assertSee($submission->tracking_code)->assertDontSee($foreign->tracking_code);
    }
    foreach ($dom->query('//a[contains(@class,"dashboard-shortcut")]') as $link) {
        expect($dom->query('.//strong', $link)->length)->toBe(1)
            ->and($dom->query('.//*[contains(@class,"dashboard-shortcut-arrow")][@aria-hidden="true"]', $link)->length)->toBe(1);
    }
    $this->get(route('submissions.show', $foreign))->assertForbidden();
})->with(['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka']);

test('common operational lists keep table semantics and readable empty records', function (string $routeName, string $label) {
    $admin = User::factory()->create()->assignRole('super_admin');
    $response = $this->actingAs($admin)->get(route($routeName))->assertOk();
    $dom = mobileRefinementDom($response->getContent());
    $table = $dom->query('//*[contains(@class,"dashboard-table--records")]//table')->item(0);
    expect($table)->not->toBeNull()
        ->and($dom->query('./thead[@role="rowgroup"]/tr[@role="row"]/th[@role="columnheader"][@scope="col"]', $table)->length)->toBeGreaterThan(0)
        ->and($dom->query('./tbody[@role="rowgroup"]/tr[@role="row"]/td[@role="cell"][@colspan]', $table)->length)->toBe(1)
        ->and(trim($dom->query('./tbody/tr/td', $table)->item(0)->textContent))->not->toBe('');
    expect($dom->query('ancestor::*[@aria-label="'.$label.' — gulir horizontal"]', $table)->length)->toBe(1);
})->with([
    ['services.index', 'Daftar layanan'],
    ['correspondence.index', 'Daftar surat masuk'],
    ['internal-tasks.index', 'Daftar penugasan internal'],
    ['report-archives.index', 'Daftar arsip laporan'],
    ['agendas.index', 'Daftar agenda'],
]);

test('service mobile records retain every availability and management field', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $service = ServiceType::factory()->create(['allow_guest' => true, 'is_confidential' => true]);
    $response = $this->actingAs($admin)->get(route('services.index'))->assertOk();
    $dom = mobileRefinementDom($response->getContent());
    $row = $dom->query('//table//tbody/tr[td/a[@href="'.route('services.edit', $service).'"]]')->item(0);
    expect($row)->not->toBeNull()
        ->and($dom->query('./td[@role="cell"]', $row)->length)->toBe(5)
        ->and($dom->query('./td/span[@class="dashboard-record-label"]', $row)->length)->toBe(4);
    $response->assertSee('Diizinkan')->assertSee('Rahasia')->assertSee('Kelola');
});

test('legacy appearance URL leads to the two-tab light account workspace', function () {
    $actor = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($actor)->get(route('appearance.edit'))->assertRedirect(route('profile.edit'));
    $response = $this->get(route('profile.edit'))->assertOk();
    $response->assertSee('Profil saya')->assertSee('Keamanan')->assertDontSee('$flux.appearance', false)->assertDontSee('Ikuti perangkat');
});

test('two factor setup retains its real qr code without dark preference inversion on the light surface', function () {
    Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]);
    $actor = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($actor)->withSession(['auth.password_confirmed_at' => time()]);
    $component = Livewire::test(Security::class)->call('enable');
    $component->assertSet('showModal', true)->assertDontSee('filter: invert(1)', false);
    expect($component->get('qrCodeSvg'))->toContain('<svg')
        ->and($actor->fresh()->two_factor_secret)->not->toBeNull();
});
