<?php

use App\Models\Division;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;

function roleNavigationDom(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

function roleNavigationArtifact(string $name, string $html): void
{
    if ($directory = getenv('LPKA_ROLE_NAV_QA_DIR')) {
        file_put_contents($directory.'/'.$name.'.html', $html);
    }
}

test('role sidebars have compact ordered destinations a footer return and one notification entry in the header', function (string $role) {
    $division = $role === 'kepala_bagian' ? Division::factory()->create(['code' => 'PMB']) : null;
    $actor = User::factory()->create(['division_id' => $division?->id])->assignRole($role);
    $response = $this->actingAs($actor)->get(route('dashboard'))->assertOk();
    $dom = roleNavigationDom($response->getContent());
    $nav = $dom->query('//nav[@data-workspace-navigation]')->item(0);
    expect($nav)->not->toBeNull()
        ->and($dom->query('.//a[@aria-current="page"]', $nav)->length)->toBe(1)
        ->and($dom->query('.//a[@href="'.route('dashboard').'"]', $nav)->item(0)->hasAttribute('aria-current'))->toBeTrue()
        ->and($dom->query('//*[@data-flux-sidebar]//a[@href="'.route('notifications.index').'"]')->length)->toBe(0)
        ->and($dom->query('//header//a[@href="'.route('notifications.index').'"]')->length)->toBe(1)
        ->and($dom->query('//nav[@data-workspace-navigation]/following-sibling::div[contains(@class,"workspace-sidebar-footer")]//a[@data-website-return]')->length)->toBe(1)
        ->and($dom->query('.//details[@open]', $nav)->length)->toBe(0);
    $labels = [];
    foreach ($dom->query('./div[1]/a/span', $nav) as $label) {
        $labels[] = trim($label->textContent);
    }
    if ($role === 'mahasiswa') {
        expect($labels)->toBe(['Dashboard', 'Layanan LPKA', 'Pengajuan Saya', 'Prestasi Mandiri']);
        foreach (['workflow.queue', 'correspondence.index', 'internal-tasks.index', 'services.index', 'report-archives.index'] as $route) {
            expect($dom->query('.//a[@href="'.route($route).'"]', $nav)->length)->toBe(0);
        }
    } else {
        expect(array_slice($labels, 0, 3))->toBe(['Dashboard', 'Pemeriksaan Pengajuan', 'Persuratan']);
        expect(in_array('Penugasan Internal', $labels, true))->toBe($role === 'kepala_lpka');
        expect($dom->query('.//a[@href="'.route('services.index').'"]', $nav)->length)->toBe(0);
        $this->get(route('workflow.queue'))->assertOk();
        roleNavigationArtifact($role.'-workflow', $this->get(route('workflow.queue'))->assertOk()->getContent());
        roleNavigationArtifact($role.'-correspondence', $this->get(route('correspondence.index'))->assertOk()->getContent());
    }
    roleNavigationArtifact($role.'-dashboard', $response->getContent());
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('student catalogue applications and document detail select their exact parent destination', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $service = ServiceType::factory()->create();
    $submission = Submission::factory()->create(['service_type_id' => $service->id, 'user_id' => $student->id]);
    foreach ([['student-services.index', [], route('student-services.index')],
        ['student-services.index', ['tab' => 'applications'], route('student-services.index', ['tab' => 'applications'])],
        ['submissions.show', [$submission], route('student-services.index', ['tab' => 'applications'])]] as [$route, $parameters, $parent]) {
        $dom = roleNavigationDom($this->actingAs($student)->get(route($route, $parameters))->assertOk()->getContent());
        $active = $dom->query('//nav[@data-workspace-navigation]//a[@aria-current="page"]');
        expect($active->length)->toBe(1)->and($active->item(0)->getAttribute('href'))->toBe($parent);
    }
});

test('reviewer resource routes and account settings select the correct parent and expand only the current category', function () {
    $head = User::factory()->create()->assignRole('kepala_lpka');
    foreach (['workflow.queue', 'correspondence.index', 'internal-tasks.index', 'agendas.index', 'report-archives.index', 'profile.edit', 'signing-settings.index'] as $route) {
        $dom = roleNavigationDom($this->actingAs($head)->get(route($route))->assertOk()->getContent());
        expect($dom->query('//nav[@data-workspace-navigation]//a[@aria-current="page"]')->length)->toBe(1);
        $open = $dom->query('//nav[@data-workspace-navigation]//details[@open]');
        expect($open->length)->toBe($route === 'report-archives.index' ? 1 : 0);
        if ($route === 'report-archives.index') {
            expect($dom->query('.//a[@aria-current="page"]', $open->item(0))->length)->toBe(1);
        }
    }
});

test('notification destination is active on the header and revoked reviewer links remain hidden and denied', function () {
    $division = Division::factory()->create();
    $actor = User::factory()->create(['division_id' => $division->id])->assignRole('kepala_bagian');
    $dom = roleNavigationDom($this->actingAs($actor)->get(route('notifications.index'))->assertOk()->getContent());
    expect($dom->query('//header//a[contains(@class,"dashboard-notification-bell")][@aria-current="page"]')->length)->toBe(1);
    $actor->roles->first()->revokePermissionTo('review-division-submission');
    $dom = roleNavigationDom($this->actingAs($actor->fresh())->get(route('dashboard'))->assertOk()->getContent());
    expect($dom->query('//nav[@data-workspace-navigation]//a[@href="'.route('workflow.queue').'"]')->length)->toBe(0)
        ->and($dom->query('//nav[@data-workspace-navigation]//a[@href="'.route('correspondence.index').'"]')->length)->toBe(0);
    $this->get(route('workflow.queue'))->assertForbidden();
    $this->get(route('correspondence.index'))->assertForbidden();
});
