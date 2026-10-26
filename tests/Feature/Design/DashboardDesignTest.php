<?php

use App\Actions\InternalTasks\CreateInternalTaskAction;
use App\Models\Division;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\PublicWebsiteSeeder;

function dashboardDesignDom(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

function assertDashboardOwnedShell(DOMXPath $dom): void
{
    $shell = $dom->query('//body/div[@class="dashboard-shell"]');
    expect($shell->length)->toBe(1);
    $workspace = $dom->query('./div[@class="dashboard-workspace"]', $shell->item(0));
    expect($workspace->length)->toBe(1)
        ->and($dom->query('./*[@data-flux-sidebar][not(@sticky)]', $shell->item(0))->length)->toBe(1)
        ->and($dom->query('./header[@data-flux-header]', $workspace->item(0))->length)->toBe(1)
        ->and($dom->query('./main[@id="dashboard-content"]', $workspace->item(0))->length)->toBe(1)
        ->and($dom->query('./header//button[@data-flux-sidebar-toggle][@aria-controls="dashboard-sidebar"]', $workspace->item(0))->length)->toBe(1);
    // These two installed Flux selectors triggered the unwanted implicit grid.
    expect($dom->query('//*[child::*[@data-flux-main]]')->length)->toBe(0)
        ->and($dom->query('//*[child::*[@data-flux-sidebar][following-sibling::*[1][@data-flux-header]]]')->length)->toBe(0);
}

test('dashboard chrome provides official branding semantic content and authorized role priorities', function (string $role) {
    $division = $role === 'kepala_bagian' ? Division::factory()->create(['name' => 'Bagian yang ditugaskan']) : null;
    $actor = User::factory()->create(['division_id' => $division?->id])->assignRole($role);
    $response = $this->actingAs($actor)->get(route('dashboard'))->assertOk();
    $dom = dashboardDesignDom($response->getContent());
    assertDashboardOwnedShell($dom);
    expect($dom->query('//body[contains(@class,"dashboard-app")]')->length)->toBe(1)
        ->and($dom->query('//main[@id="dashboard-content"][@tabindex="-1"]')->length)->toBe(1)
        ->and($dom->query('//a[@href="#dashboard-content"]')->length)->toBe(1)
        ->and($dom->query('//h1')->length)->toBe(1)
        ->and($dom->query('//*[@data-dashboard-role="'.$role.'"]')->length)->toBe(1)
        ->and($dom->query('//*[@data-flux-sidebar]//img[@src="'.asset('images/branding/lpka-logo.png').'"][@width="1881"][@height="1881"]')->length)->toBe(1)
        ->and($dom->query('//*[@data-flux-sidebar]//a[@href="'.route('dashboard').'"][@aria-current="page"]')->length)->toBe(1)
        ->and($dom->query('//a[@data-website-return][@href="'.route('home').'"]')->length)->toBe($role === 'super_admin' ? 1 : 2)
        ->and($dom->query('//dialog[@aria-labelledby="dashboard-confirm-title"][@aria-describedby="dashboard-confirm-description"]')->length)->toBe(1)
        ->and($dom->query('//*[@data-flux-sidebar-toggle][@aria-label]')->length)->toBe(1)
        ->and($dom->query('//form[@action="'.route('logout').'"]/input[@name="_token"]')->length)->toBe(2);
    $menus = '//*[@data-flux-sidebar]//a';
    if ($role === 'mahasiswa') {
        expect($dom->query($menus.'[@href="'.route('services.index').'"]')->length)->toBe(0)
            ->and($dom->query($menus.'[@href="'.route('report-archives.index').'"]')->length)->toBe(0)
            ->and($dom->query($menus.'[@href="'.route('internal-tasks.index').'"]')->length)->toBe(0)
            ->and($dom->query($menus.'[@href="'.route('workflow.queue').'"]')->length)->toBe(0);
        $response->assertSee('Perjalanan Prestasimu')->assertSee('Prestasi Terbaru')->assertDontSee('Layanan dan tindak lanjut')->assertDontSee('Riwayat pengajuan');
    } else {
        $response->assertSee('data-analytics-dashboard', false)->assertSee('Distribusi status')->assertSee('Perlu tindakan');
        if ($role !== 'super_admin') {
            expect($dom->query($menus.'[@href="'.route('services.index').'"]')->length)->toBe(0)
                ->and($dom->query($menus.'[@href="'.route('public-content.index', 'news').'"]')->length)->toBe(0);
        }
        if ($role === 'kepala_bagian') {
            $response->assertSee($division->name);
            expect($dom->query($menus.'[@href="'.route('internal-tasks.index').'"]')->length)->toBe(0);
        }
    }
    foreach ($dom->query('//main//table') as $table) {
        expect($dom->query('ancestor::*[@role="region"][@tabindex="0"][@aria-label]', $table)->length)->toBeGreaterThan(0);
    }
    if ($role === 'mahasiswa') {
        $unassigned = User::factory()->create();
        $this->actingAs($unassigned)->get(route('profile.edit'))->assertOk()->assertSee('Akun terautentikasi')->assertDontSee('Kepala LPKA');
        $this->get(route('dashboard'))->assertForbidden();
    }
})->with(['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka']);

test('each division uses the shared workspace while foreign records and filters remain excluded', function (string $code) {
    $own = Division::factory()->create(['code' => $code, 'name' => 'Divisi '.$code]);
    $other = Division::factory()->create();
    $actor = User::factory()->create(['division_id' => $own->id])->assignRole('kepala_bagian');
    $service = ServiceType::factory()->create(['division_id' => $own->id]);
    $submission = Submission::factory()->create(['service_type_id' => $service->id, 'division_id' => $own->id, 'title' => 'Berkas bagian sendiri', 'status' => 'IN_REVIEW', 'submitted_at' => now()]);
    $foreignService = ServiceType::factory()->create(['division_id' => $other->id]);
    $foreign = Submission::factory()->create(['service_type_id' => $foreignService->id, 'division_id' => $other->id, 'title' => 'Berkas divisi lain tidak boleh tampil', 'status' => 'SUBMITTED', 'submitted_at' => now()]);
    $response = $this->actingAs($actor)->get(route('dashboard'))->assertOk()->assertSee($own->name)->assertSee($submission->title)->assertDontSee($foreign->title);
    expect(dashboardDesignDom($response->getContent())->query('//select[@name="service_type_id"]/option[@value="'.$foreignService->id.'"]')->length)->toBe(0);
    $this->get(route('submissions.show', $foreign))->assertForbidden();
})->with(['PMB', 'KWI', 'KAL']);

test('existing management screens expose one page heading breadcrumbs and accessible table regions', function (string $routeName, array $parameters) {
    $this->seed(PublicWebsiteSeeder::class);
    $actor = User::factory()->create()->assignRole('super_admin');
    $this->withSession(['auth.password_confirmed_at' => time()]);
    $this->actingAs($actor);
    if ($routeName === 'appearance.edit') {
        $this->get(route($routeName))->assertRedirect(route('profile.edit'));
        $routeName = 'profile.edit';
    }
    $response = $this->get(route($routeName, $parameters))->assertOk();
    $dom = dashboardDesignDom($response->getContent());
    assertDashboardOwnedShell($dom);
    expect($dom->query('//h1')->length)->toBe(1)
        ->and($dom->query('//nav[@aria-label="Jejak navigasi dashboard"]//span[@aria-current="page"]')->length)->toBe(1)
        ->and($dom->query('//main//*[contains(concat(" ",normalize-space(@class)," ")," dashboard-page ")]')->length)->toBeGreaterThan(0);
    foreach ($dom->query('//main//table[not(ancestor::*[contains(@class,"dashboard-calendar")])]') as $table) {
        expect($dom->query('ancestor::*[@role="region"][@tabindex="0"][@aria-label]', $table)->length)->toBeGreaterThan(0);
    }
    foreach ($dom->query('//main//form[translate(@method,"POST","post")="post"][not(@*[name()="wire:submit"])]') as $form) {
        expect($dom->query('.//input[@name="_token"]', $form)->length)->toBe(1);
    }
})->with([
    ['workflow.queue', []], ['services.index', []], ['services.create', []],
    ['correspondence.index', []], ['agendas.index', []], ['agendas.create', []],
    ['administrative-archive.index', []], ['internal-tasks.index', []],
    ['questionnaires.index', []], ['questionnaires.create', []],
    ['report-archives.index', []], ['report-archives.create', []],
    ['report-types.index', []], ['reports.index', []], ['audit.index', []],
    ['integrations.index', []], ['ai.assistant', []], ['ai.management', []],
    ['notifications.index', []], ['profile.edit', []], ['security.edit', []], ['appearance.edit', []],
    ['public-content.index', ['news']], ['public-content.index', ['ormawas']],
    ['public-content.index', ['pages']], ['public-content.create', ['news']], ['public-content.create', ['ormawas']],
]);

test('student draft retains metadata upload payloads comments and explicit send confirmation', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $service = ServiceType::factory()->create();
    $requirement = ServiceRequirement::factory()->for($service)->create();
    $submission = Submission::factory()->create(['service_type_id' => $service->id, 'division_id' => $service->division_id, 'user_id' => $student->id, 'status' => 'DRAFT']);
    $submission->comments()->create(['visibility' => 'INTERNAL', 'body' => 'Private internal material']);
    $response = $this->actingAs($student)->get(route('submissions.show', $submission))->assertOk()->assertDontSee('Private internal material');
    $dom = dashboardDesignDom($response->getContent());
    expect($dom->query('//form[@action="'.route('submissions.files.store', $submission).'"][@enctype="multipart/form-data"]//input[@name="service_requirement_id"][@value="'.$requirement->id.'"]')->length)->toBe(1)
        ->and($dom->query('//form[@action="'.route('submissions.files.store', $submission).'"]//input[@type="file"][@name="file"][@required]')->length)->toBe(1)
        ->and($dom->query('//form[@action="'.route('submissions.submit', $submission).'"][@data-confirm-message][@onsubmit]')->length)->toBe(1)
        ->and($dom->query('//form[@action="'.route('submissions.metadata', $submission).'"]//input[@name="_method"][@value="PUT"]')->length)->toBe(1);
    expect($submission->fresh()->status)->toBe('DRAFT');
});

test('head task form retains exact recipient and private upload controls without granting others access', function () {
    $head = User::factory()->create()->assignRole('kepala_lpka');
    $staff = User::factory()->create()->assignRole('super_admin');
    $other = User::factory()->create()->assignRole('super_admin');
    $response = $this->actingAs($head)->get(route('internal-tasks.create'))->assertOk();
    $dom = dashboardDesignDom($response->getContent());
    expect($dom->query('//form[@action="'.route('internal-tasks.store').'"][@enctype="multipart/form-data"][@data-confirm-message]')->length)->toBe(1)
        ->and($dom->query('//select[@name="assigned_to"][@required]/option[@value="'.$staff->id.'"]')->length)->toBe(1)
        ->and($dom->query('//input[@name="file"][@accept=".pdf"]')->length)->toBe(1);
    $task = app(CreateInternalTaskAction::class)->execute($head, ['title' => 'Controlled private task', 'instructions' => 'Only for recipient', 'destination_office' => 'ADUM', 'assigned_to' => $staff->id]);
    $this->actingAs($staff)->get(route('internal-tasks.show', $task))->assertOk()->assertSee('Dokumen dan versi')->assertSee('Only for recipient');
    $this->actingAs($other)->get(route('internal-tasks.show', $task))->assertForbidden();
});
