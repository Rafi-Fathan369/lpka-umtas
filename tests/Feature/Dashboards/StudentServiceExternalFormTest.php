<?php

use App\Models\AuditLog;
use App\Models\Division;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\SubmissionApproval;
use App\Models\User;
use Illuminate\Support\Facades\Http;

function externalFormDom(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

function externalFormSettings(ServiceType $service, array $overrides = []): array
{
    return array_replace($service->only(['name', 'code', 'slug', 'description', 'division_id', 'allow_guest', 'is_confidential', 'is_active', 'is_public']), $overrides);
}

beforeEach(function () {
    Http::preventStrayRequests();
});

it('publishes the exact administrator saved form on public and student details without changing historical data', function (string $code, string $name, string $profile) {
    $admin = User::factory()->create()->assignRole('super_admin');
    $student = User::factory()->create()->assignRole('mahasiswa');
    $service = ServiceType::factory()->create(['code' => $code, 'name' => $name, 'form_profile' => $profile]);
    $other = ServiceType::factory()->create(['name' => 'Unrelated service']);
    $requirement = ServiceRequirement::factory()->for($service)->create();
    $step = ServiceWorkflowStep::factory()->for($service)->create();
    $legacy = Submission::factory()->create(['service_type_id' => $service->id, 'user_id' => $student->id,
        'form_profile' => $profile, 'submission_method' => 'INTERNAL', 'status' => 'APPROVED']);
    $approval = SubmissionApproval::factory()->create(['submission_id' => $legacy->id, 'workflow_step_id' => $step->id, 'approver_id' => $admin->id]);
    $before = [$legacy->fresh()->getAttributes(), $approval->fresh()->getAttributes(), $step->fresh()->getAttributes(), $requirement->fresh()->getAttributes(), $other->fresh()->getAttributes()];

    $this->actingAs($student)->get(route('student-services.show', $service->slug))->assertOk()
        ->assertSee($name)->assertSee('Ajukan Sekarang')->assertDontSee('Buka Formulir');
    $editor = $this->actingAs($admin)->get(route('services.edit', $service))->assertOk();
    $editorDom = externalFormDom($editor->getContent());
    expect($editorDom->query('//form[@id="service-settings-form"]//input[@name="external_url"]')->length)->toBe(1)
        ->and($editorDom->query('//form[@id="service-settings-form"]//input[@name="submission_method"][@value="EXTERNAL_LINK"]')->length)->toBe(1);

    // Reserved test domains are fixtures only. No live URL or HTTP request is created.
    $firstUrl = 'https://forms.example.test/'.$service->slug.'?source=lpka&mode=student';
    $this->put(route('services.update', $service), externalFormSettings($service, ['submission_method' => 'EXTERNAL_LINK', 'external_url' => $firstUrl]))
        ->assertSessionHasNoErrors()->assertRedirect(route('services.edit', $service));
    expect($service->fresh()->externalSubmissionUrl())->toBe($firstUrl)
        ->and($service->fresh()->form_profile->value)->toBe($profile);

    foreach ([$firstUrl, 'https://forms.example.test/updated/'.$service->slug.'?ref=lpka&lang=id'] as $url) {
        if ($url !== $firstUrl) {
            $this->actingAs($admin)->put(route('services.update', $service), externalFormSettings($service, ['submission_method' => 'EXTERNAL_LINK', 'external_url' => $url]))->assertSessionHasNoErrors();
        }
        $detail = $this->actingAs($student)->get(route('student-services.show', $service->slug))->assertOk()
            ->assertSee('Buka Formulir')->assertDontSee('Formulir belum tersedia.');
        $public = $this->get(route('public.service', $service->slug))->assertOk();
        foreach ([$detail, $public] as $page) {
            $dom = externalFormDom($page->getContent());
            $links = $dom->query('//a[@href="'.$url.'"]');
            expect($links->length)->toBeGreaterThan(0);
            foreach ($links as $link) {
                expect($link->getAttribute('target'))->toBe('_blank')
                    ->and($link->getAttribute('rel'))->toBe('noopener noreferrer')
                    ->and($link->hasAttribute('wire:navigate'))->toBeFalse();
            }
        }
        if ($url !== $firstUrl) {
            $detail->assertDontSee(e($firstUrl), false);
            $public->assertDontSee(e($firstUrl), false);
        }
    }

    $this->postJson(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Attempted old intake', 'intent' => 'draft'])
        ->assertUnprocessable()->assertJsonValidationErrors('service_type_id');
    expect(Submission::count())->toBe(1)
        ->and([$legacy->fresh()->getAttributes(), $approval->fresh()->getAttributes(), $step->fresh()->getAttributes(), $requirement->fresh()->getAttributes(), $other->fresh()->getAttributes()])->toBe($before)
        ->and(AuditLog::where('event', 'SERVICE_CONFIGURATION_SAVED')->where('subject_id', $service->id)->count())->toBeGreaterThanOrEqual(3);

    $this->actingAs($admin)->put(route('services.update', $service), externalFormSettings($service, ['is_active' => false]))->assertSessionHasNoErrors();
    $this->actingAs($student)->get(route('student-services.show', $service->slug))->assertNotFound();
    $this->get(route('public.service', $service->slug))->assertNotFound();
    $this->get(route('student-services.index'))->assertOk()->assertDontSee($name);
})->with([
    ['P2MW', 'P2MW', 'STANDARD'],
    ['PKM', 'PKM', 'STANDARD'],
    ['SK_ORMAWA', 'SK Kepengurusan ORMAWA', 'ORMAWA_SK'],
    ['SURAT', 'Surat', 'STANDARD'],
    ['OTHER', 'Layanan aktif lainnya', 'STANDARD'],
]);

it('rejects unsafe or missing administrator URLs without replacing the saved form', function (?string $url) {
    $admin = User::factory()->create()->assignRole('super_admin');
    $student = User::factory()->create()->assignRole('mahasiswa');
    $service = ServiceType::factory()->create(['form_profile' => 'ORMAWA_SK', 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.test/official']);
    $before = $service->fresh()->getAttributes();
    $this->actingAs($admin)->put(route('services.update', $service), externalFormSettings($service, ['submission_method' => 'EXTERNAL_LINK', 'external_url' => $url]))
        ->assertSessionHasErrors('external_url');
    expect($service->fresh()->getAttributes())->toBe($before);
    $this->actingAs($student)->get(route('student-services.show', $service->slug))->assertOk()->assertSee(e($service->external_url), false);
})->with([null, '', 'javascript:alert(1)', 'http://forms.example.test/insecure', 'https://user:password@example.test/form', 'https://example.test/form%0aInjected']);

it('does not let non administrators change the shared form configuration', function (string $role) {
    $user = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null])->assignRole($role);
    $service = ServiceType::factory()->create();
    $before = $service->fresh()->getAttributes();
    $this->actingAs($user)->put(route('services.update', $service), externalFormSettings($service, ['submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.test/forged']))->assertForbidden();
    expect($service->fresh()->getAttributes())->toBe($before);
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);
