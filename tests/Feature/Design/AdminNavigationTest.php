<?php

use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\User;

function adminNavigationDom(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

test('admin sidebar has five destinations with administration features available through the hub', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    $dom = adminNavigationDom($response->getContent());
    $nav = $dom->query('//nav[@data-admin-navigation]')->item(0);
    $labels = [];
    foreach ($dom->query('./a/span', $nav) as $label) {
        $labels[] = trim($label->textContent);
    }
    expect($labels)->toBe(['Dashboard', 'Pengajuan', 'Layanan', 'Pengguna', 'Administrasi'])
        ->and($dom->query('./details', $nav)->length)->toBe(0)
        ->and($dom->query('.//a[@href="'.route('workflow.queue', ['scope' => 'all']).'"]', $nav)->length)->toBe(1)
        ->and($dom->query('.//a[@href="'.route('submissions.proposals').'"]', $nav)->length)->toBe(0)
        ->and($dom->query('.//a[@href="'.route('notifications.index').'"]', $nav)->length)->toBe(0)
        ->and($dom->query('//header//a[@href="'.route('notifications.index').'"][@aria-label]')->length)->toBe(1)
        ->and($dom->query('//div[@class="admin-sidebar-footer"]//a[@href="'.route('home').'"]')->length)->toBe(1);
    $hub = adminNavigationDom($this->get(route('administration.index'))->assertOk()->getContent());
    foreach (['correspondence.index', 'internal-tasks.index', 'agendas.index', 'questionnaires.index', 'administrative-archive.index', 'report-archives.index', 'reports.index', 'audit.index', 'integrations.index', 'ai.assistant', 'ai.management'] as $route) {
        expect($hub->query('//main//a[@href="'.route($route).'"]')->length)->toBe(1);
    }
});

test('admin submission tabs use the real authorized queue status search and monitoring routes', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $service = ServiceType::factory()->create();
    $step = ServiceWorkflowStep::factory()->for($service)->create(['role_key' => 'super_admin']);
    $rows = [];
    foreach (['SUBMITTED', 'IN_REVIEW', 'REVISED'] as $status) {
        $rows[$status] = Submission::factory()->create(['service_type_id' => $service->id, 'division_id' => $service->division_id, 'current_workflow_step_id' => $step->id, 'status' => $status, 'title' => 'Tab '.$status]);
    }
    $confidential = Submission::factory()->create(['service_type_id' => $service->id, 'division_id' => $service->division_id, 'current_workflow_step_id' => $step->id, 'status' => 'SUBMITTED', 'is_confidential' => true]);
    foreach ($rows as $status => $row) {
        $response = $this->actingAs($admin)->get(route('workflow.queue', ['status' => $status, 'q' => 'Tab']))->assertOk();
        expect($response->viewData('submissions')->pluck('id')->all())->toBe([$row->id]);
        $dom = adminNavigationDom($response->getContent());
        $active = $dom->query('//nav[@aria-label="Navigasi Pengajuan dan LPJ"]/a[@aria-current="page"]');
        expect($active->length)->toBe(1)->and($active->item(0)->getAttribute('href'))->toContain('status='.$status)
            ->and($dom->query('//nav[@data-admin-navigation]/a[@aria-current="page"]')->length)->toBe(1);
    }
    $all = $this->get(route('workflow.queue'))->assertOk();
    expect($all->viewData('submissions')->total())->toBe(3);
    $this->get(route('submissions.show', $confidential))->assertForbidden();
    $monitor = $this->get(route('submissions.proposals'))->assertOk();
    $dom = adminNavigationDom($monitor->getContent());
    expect($dom->query('//nav[@aria-label="Navigasi Pengajuan dan LPJ"]/a[@aria-current="page"]')->item(0)->getAttribute('href'))->toBe(route('submissions.proposals'));
    $this->get(route('workflow.queue', ['status' => 'INVALID']))->assertSessionHasErrors('status');
    $this->get(route('workflow.queue', ['status' => 'SUBMITTED', 'q' => 'no matching title']))->assertOk()->assertViewHas('submissions', fn ($rows) => $rows->isEmpty());
});

test('admin navigation respects revoked capabilities and retains existing route denials', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $admin->roles->first()->revokePermissionTo(['manage-users', 'manage-services']);
    $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    $dom = adminNavigationDom($response->getContent());
    foreach (['services.index', 'users.index', 'users.access'] as $route) {
        expect($dom->query('//nav[@data-admin-navigation]//a[@href="'.route($route).'"]')->length)->toBe(0);
        $this->get(route($route))->assertForbidden();
    }
    $student = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($student)->get(route('workflow.queue'))->assertForbidden();
    expect(adminNavigationDom($this->get(route('dashboard'))->assertOk()->getContent())->query('//nav[@data-admin-navigation]')->length)->toBe(0);
});
