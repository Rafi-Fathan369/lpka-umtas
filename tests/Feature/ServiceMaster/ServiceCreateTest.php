<?php

use App\Models\Division;
use App\Models\ServiceType;
use App\Models\User;

function serviceCreateDom(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

test('generic create displays only the four basic fields and no editor tabs or LPJ settings', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $response = $this->actingAs($admin)->get(route('services.create'))->assertOk()->assertViewIs('service-master.create')
        ->assertDontSee('Proposal Kegiatan → LPJ')->assertDontSee('data-premium-tabs', false);
    $dom = serviceCreateDom($response->getContent());
    $form = $dom->query('//form[@action="'.route('services.store').'"]')->item(0);
    $fields = [];
    foreach ($dom->query('.//input[@name!="_token"] | .//textarea | .//select', $form) as $field) {
        $fields[] = $field->getAttribute('name');
    }
    expect($fields)->toBe(['name', 'code', 'description', 'division_id']);
    expect($dom->query('.//button[@type="submit"]', $form)->length)->toBe(1)
        ->and($dom->query('.//a[@href="'.route('services.index').'"]', $form)->length)->toBe(1);
});

test('minimal create generates a slug saves inactive and opens that exact service editor', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $division = Division::factory()->create();
    $existing = ServiceType::factory()->create();
    $before = $existing->fresh()->getAttributes();
    $data = ['name' => 'Layanan baru umum', 'code' => 'BARU_01', 'description' => 'Deskripsi resmi', 'division_id' => $division->id];
    $response = $this->actingAs($admin)->post(route('services.store'), $data + ['is_active' => true, 'proposal_lpj_enabled' => true, 'lpj_service_type_id' => 999999]);
    $response->assertSessionHasNoErrors();
    $created = ServiceType::where('code', 'BARU_01')->sole();
    $response->assertRedirect(route('services.edit', $created));
    expect($created->name)->toBe($data['name'])->and($created->description)->toBe($data['description'])
        ->and($created->division_id)->toBe($division->id)->and($created->slug)->not->toBeEmpty()
        ->and($created->is_active)->toBeFalse()->and($created->proposal_lpj_enabled)->toBeFalse()
        ->and($created->lpj_service_type_id)->toBeNull()->and($created->requirements()->count())->toBe(0)
        ->and($created->workflowSteps()->count())->toBe(0)->and($existing->fresh()->getAttributes())->toBe($before);
    $edit = $this->get(route('services.edit', $created))->assertOk()->assertViewHas('service', fn ($row) => $row->is($created));
    expect(serviceCreateDom($edit->getContent())->query('//nav[@aria-label="Tahap pengaturan layanan"]/a')->length)->toBe(4);
    $this->get(route('services.edit', $existing))->assertOk()->assertViewHas('service', fn ($row) => $row->is($existing));
    $this->get(route('services.create'))->assertOk()->assertViewIs('service-master.create')->assertDontSee('proposal_lpj_enabled');
    $this->post(route('services.store'), $data)->assertSessionHasErrors('code');
});

test('LPJ configuration appears only on the saved PROP standard service', function (string $code, string $profile, bool $guest) {
    $admin = User::factory()->create()->assignRole('super_admin');
    $service = ServiceType::factory()->create(['code' => $code, 'form_profile' => $profile, 'allow_guest' => $guest]);
    $response = $this->actingAs($admin)->get(route('services.edit', $service))->assertOk();
    $dom = serviceCreateDom($response->getContent());
    expect($dom->query('//select[@name="proposal_lpj_enabled"]')->length)->toBe($code === 'PROP' ? 1 : 0)
        ->and($dom->query('//input[@name="lpj_deadline_days"]')->length)->toBe($code === 'PROP' ? 1 : 0);
})->with([
    ['PROP', 'STANDARD', false], ['KONSEL', 'STANDARD', false], ['SK_TEST', 'ORMAWA_SK', false],
    ['SURAT_TEST', 'CORRESPONDENCE', true], ['OTHER', 'STANDARD', false], ['LPJ_TEST', 'LPJ', false],
]);

test('non proposal edits preserve policy defaults and reject forged LPJ configuration changes', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $service = ServiceType::factory()->create();
    $data = ['name' => $service->name, 'code' => $service->code, 'slug' => $service->slug, 'division_id' => $service->division_id,
        'allow_guest' => false, 'is_confidential' => false, 'is_active' => false];
    $this->actingAs($admin)->put(route('services.update', $service), $data + ['lpj_deadline_days' => 30])->assertSessionHasErrors('proposal_lpj_enabled');
    expect($service->fresh()->lpj_deadline_days)->toBe(7);
    $this->put(route('services.update', $service), $data)->assertSessionHasNoErrors();
    expect($service->fresh()->proposal_lpj_enabled)->toBeFalse();
});
