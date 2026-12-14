<?php

use App\Models\Division;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\User;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\ServiceMasterSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

function serviceMasterTypePayload(array $overrides = []): array
{
    return array_replace([
        'division_id' => Division::factory()->create()->id,
        'code' => 'CUSTOM', 'name' => 'Layanan Konfigurasi', 'slug' => 'layanan-konfigurasi',
        'description' => 'Deskripsi layanan', 'allow_guest' => false,
        'is_confidential' => false, 'is_active' => true,
    ], $overrides);
}

function serviceMasterRequirementPayload(array $overrides = []): array
{
    return array_replace([
        'name' => 'Proposal', 'document_code' => 'PROP', 'description' => 'Dokumen utama',
        'is_required' => true, 'allowed_extensions' => ['pdf', 'docx'],
        'max_size_mb' => 10, 'sort_order' => 1,
    ], $overrides);
}

function serviceMasterWorkflowPayload(array $overrides = []): array
{
    return array_replace([
        'step_order' => 1, 'role_key' => 'kepala_bagian', 'name' => 'Review Bagian',
        'description' => null, 'is_required' => true,
    ], $overrides);
}

beforeEach(function () {
    $this->actingAs(User::factory()->create()->assignRole('super_admin'));
});

test('super admin can render the list and every configuration form', function () {
    $service = ServiceType::factory()->create();
    $requirement = ServiceRequirement::factory()->for($service)->create();
    $step = ServiceWorkflowStep::factory()->for($service)->create();

    $this->get(route('services.index'))->assertOk()->assertSee($service->name);
    $this->get(route('services.create'))->assertOk()->assertSee('Tambah layanan');
    $this->get(route('services.edit', $service))->assertOk()->assertSee($requirement->name)->assertSee($step->name);
    $this->get(route('services.requirements.create', $service))->assertOk();
    $this->get(route('services.requirements.edit', [$service, $requirement]))->assertOk();
    $this->get(route('services.workflow.create', $service))->assertOk();
    $this->get(route('services.workflow.edit', [$service, $step]))->assertOk();
});

test('super admin can create and edit a service with its division and configuration flags', function () {
    $data = serviceMasterTypePayload(['allow_guest' => true, 'is_confidential' => true]);
    $this->post(route('services.store'), $data)->assertSessionHasNoErrors();
    $service = ServiceType::where('code', 'CUSTOM')->firstOrFail();

    expect($service->division->id)->toBe($data['division_id'])
        ->and($service->division->serviceTypes->sole()->is($service))->toBeTrue()
        ->and($service->allow_guest)->toBeTrue()->and($service->is_confidential)->toBeTrue();

    $data['name'] = 'Layanan Diperbarui';
    $data['is_active'] = false;
    $data['allow_guest'] = false;
    $this->put(route('services.update', $service), $data)->assertSessionHasNoErrors();
    expect($service->fresh()->name)->toBe('Layanan Diperbarui')
        ->and($service->fresh()->is_active)->toBeFalse()->and($service->fresh()->allow_guest)->toBeFalse();
});

test('unauthorized roles cannot read or mutate service configuration', function (string $role) {
    $user = User::factory()->create([
        'division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null,
    ])->assignRole($role);
    // Even a directly assigned capability must not bypass the Super Admin boundary.
    $user->givePermissionTo('manage-services');
    $service = ServiceType::factory()->create();
    $requirement = ServiceRequirement::factory()->for($service)->create();
    $step = ServiceWorkflowStep::factory()->for($service)->create();
    $this->actingAs($user);

    $this->get(route('services.index'))->assertForbidden();
    $this->get(route('services.edit', $service))->assertForbidden();
    $this->post(route('services.store'), serviceMasterTypePayload())->assertForbidden();
    $this->put(route('services.update', $service), serviceMasterTypePayload())->assertForbidden();
    $this->post(route('services.requirements.store', $service), serviceMasterRequirementPayload())->assertForbidden();
    $this->put(route('services.requirements.update', [$service, $requirement]), serviceMasterRequirementPayload())->assertForbidden();
    $this->delete(route('services.requirements.destroy', [$service, $requirement]))->assertForbidden();
    $this->post(route('services.workflow.store', $service), serviceMasterWorkflowPayload())->assertForbidden();
    $this->put(route('services.workflow.update', [$service, $step]), serviceMasterWorkflowPayload())->assertForbidden();
    $this->delete(route('services.workflow.destroy', [$service, $step]))->assertForbidden();

    foreach ([$service, $requirement, $step] as $record) {
        expect(Gate::forUser($user)->allows('update', $record))->toBeFalse();
    }
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('guests cannot access service management', function () {
    auth()->logout();
    $this->get(route('services.index'))->assertRedirect(route('login'));
    $this->post(route('services.store'), serviceMasterTypePayload())->assertRedirect(route('login'));
});

test('inactive administrators and administrators lacking manage services are rejected', function (bool $inactive) {
    $user = User::factory()->create(['is_active' => ! $inactive])->assignRole('super_admin');
    if (! $inactive) {
        $user->removeRole('super_admin');
        $role = Role::findByName('super_admin');
        $role->revokePermissionTo('manage-services');
        $user->assignRole($role);
    }
    $this->actingAs($user)->get(route('services.index'))->assertForbidden();
})->with([true, false]);

test('duplicate service codes and slugs are rejected on create and update', function (string $field) {
    $first = ServiceType::factory()->create();
    $second = ServiceType::factory()->create();
    $data = serviceMasterTypePayload([$field => $first->$field]);

    $this->postJson(route('services.store'), $data)->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->putJson(route('services.update', $second), $data)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with(['code', 'slug']);

test('invalid division references and service flag values are rejected', function () {
    $this->postJson(route('services.store'), serviceMasterTypePayload(['division_id' => 999999]))
        ->assertUnprocessable()->assertJsonValidationErrors('division_id');
    $this->postJson(route('services.store'), serviceMasterTypePayload(['allow_guest' => 'invalid']))
        ->assertUnprocessable()->assertJsonValidationErrors('allow_guest');
});

test('unused service deletion uses its authorized action and deactivation retains configuration', function () {
    $service = ServiceType::factory()->create();
    $requirement = ServiceRequirement::factory()->for($service)->create();
    $step = ServiceWorkflowStep::factory()->for($service)->create();

    expect(Gate::allows('delete', $service))->toBeTrue();
    $this->delete(route('services.update', $service))->assertMethodNotAllowed();
    expect(fn () => $service->delete())->toThrow(LogicException::class);
    $service->update(['is_active' => false]);
    expect($requirement->fresh())->not->toBeNull()->and($step->fresh())->not->toBeNull();
});

test('availability and guest scopes exclude inactive services and divisions', function () {
    $enabled = ServiceType::factory()->create(['allow_guest' => true]);
    $private = ServiceType::factory()->create(['allow_guest' => false]);
    $disabled = ServiceType::factory()->create(['allow_guest' => true, 'is_active' => false]);
    $divisionDisabled = ServiceType::factory()->for(Division::factory()->create(['is_active' => false]))->create(['allow_guest' => true]);

    expect(ServiceType::available()->pluck('id')->sort()->values()->all())->toBe(collect([$enabled->id, $private->id])->sort()->values()->all())
        ->and(ServiceType::guestEnabled()->pluck('id')->all())->toBe([$enabled->id])
        ->and($disabled->isAvailable())->toBeFalse()->and($divisionDisabled->isAvailable())->toBeFalse();
    $enabled->update(['is_active' => false]);
    expect(ServiceType::guestEnabled()->count())->toBe(0);
    $enabled->update(['is_active' => true]);
    expect($enabled->isAvailable())->toBeTrue();
});

test('super admin can configure required and optional documents without uploads', function (bool $required) {
    $service = ServiceType::factory()->create();
    $data = serviceMasterRequirementPayload(['is_required' => $required, 'max_size_mb' => 12.50]);
    $this->post(route('services.requirements.store', $service), $data)->assertSessionHasNoErrors();
    $requirement = $service->requirements()->sole();

    expect($requirement->serviceType->is($service))->toBeTrue()
        ->and($requirement->is_required)->toBe($required)
        ->and($requirement->allowed_extensions)->toBe(['pdf', 'docx'])
        ->and($requirement->max_size_mb)->toBe('12.50');

    $data['name'] = 'Dokumen Diperbarui';
    $data['is_required'] = ! $required;
    $this->put(route('services.requirements.update', [$service, $requirement]), $data)->assertSessionHasNoErrors();
    expect($requirement->fresh()->name)->toBe('Dokumen Diperbarui')
        ->and($requirement->fresh()->is_required)->toBe(! $required);
    $this->delete(route('services.requirements.destroy', [$service, $requirement]))->assertRedirect();
    expect($service->requirements()->count())->toBe(0);
})->with([true, false]);

test('requirements are ordered by configured order with a deterministic tie breaker', function () {
    $service = ServiceType::factory()->create();
    foreach ([['C', 3], ['B', 2], ['A', 1]] as [$code, $order]) {
        ServiceRequirement::factory()->for($service)->create(['document_code' => $code, 'sort_order' => $order]);
    }
    expect($service->requirements()->pluck('document_code')->all())->toBe(['A', 'B', 'C']);
});

test('document codes are unique per service but may repeat in different services', function () {
    $service = ServiceType::factory()->create();
    ServiceRequirement::factory()->for($service)->create();
    $this->postJson(route('services.requirements.store', $service), serviceMasterRequirementPayload())
        ->assertUnprocessable()->assertJsonValidationErrors('document_code');
    $this->post(route('services.requirements.store', ServiceType::factory()->create()), serviceMasterRequirementPayload())
        ->assertSessionHasNoErrors();
});

test('invalid requirement configurations are rejected', function (string $field, mixed $value) {
    $this->postJson(route('services.requirements.store', ServiceType::factory()->create()), serviceMasterRequirementPayload([$field => $value]))
        ->assertUnprocessable()->assertJsonValidationErrors($field === 'allowed_extensions' && is_array($value) && $value !== [] ? 'allowed_extensions.0' : $field);
})->with([
    ['allowed_extensions', []], ['allowed_extensions', 'pdf'], ['allowed_extensions', ['exe']],
    ['max_size_mb', 0], ['max_size_mb', 1.234], ['sort_order', -1], ['is_required', 'invalid'],
]);

test('child route binding prevents access through a different service parent', function () {
    $own = ServiceType::factory()->create();
    $other = ServiceType::factory()->create();
    $requirement = ServiceRequirement::factory()->for($own)->create();
    $step = ServiceWorkflowStep::factory()->for($own)->create();

    $this->get(route('services.requirements.edit', [$other, $requirement]))->assertNotFound();
    $this->put(route('services.requirements.update', [$other, $requirement]), serviceMasterRequirementPayload())->assertNotFound();
    $this->delete(route('services.requirements.destroy', [$other, $requirement]))->assertNotFound();
    $this->get(route('services.workflow.edit', [$other, $step]))->assertNotFound();
    $this->put(route('services.workflow.update', [$other, $step]), serviceMasterWorkflowPayload())->assertNotFound();
    $this->delete(route('services.workflow.destroy', [$other, $step]))->assertNotFound();
    expect($requirement->fresh()->service_type_id)->toBe($own->id)->and($step->fresh()->service_type_id)->toBe($own->id);
});

test('the requirement form safely redisplays a rejected non-array extension value', function () {
    $service = ServiceType::factory()->create();
    $this->from(route('services.requirements.create', $service))
        ->post(route('services.requirements.store', $service), serviceMasterRequirementPayload(['allowed_extensions' => 'pdf']))
        ->assertSessionHasErrors('allowed_extensions');
    $this->withCookie(config('session.cookie'), session()->getId())
        ->get(route('services.requirements.create', $service))
        ->assertOk()->assertSee('Pilih ekstensi dokumen yang diizinkan.');
});

test('payloads cannot change the authoritative parent service', function () {
    $service = ServiceType::factory()->create();
    $other = ServiceType::factory()->create();
    $this->postJson(route('services.requirements.store', $service), serviceMasterRequirementPayload(['service_type_id' => $other->id]))
        ->assertUnprocessable()->assertJsonValidationErrors('service_type_id');
    $this->postJson(route('services.workflow.store', $service), serviceMasterWorkflowPayload(['service_type_id' => $other->id]))
        ->assertUnprocessable()->assertJsonValidationErrors('service_type_id');
});

test('super admin can create edit reorder and remove workflow configuration', function () {
    $service = ServiceType::factory()->create();
    $this->post(route('services.workflow.store', $service), serviceMasterWorkflowPayload())->assertSessionHasNoErrors();
    $step = $service->workflowSteps()->sole();
    expect($step->serviceType->is($service))->toBeTrue();
    $this->put(route('services.workflow.update', [$service, $step]), serviceMasterWorkflowPayload([
        'step_order' => 3, 'role_key' => 'kepala_lpka', 'is_required' => false,
    ]))->assertSessionHasNoErrors();
    expect($step->fresh()->step_order)->toBe(3)->and($step->fresh()->role_key)->toBe('kepala_lpka')
        ->and($step->fresh()->is_required)->toBeFalse();
    $this->delete(route('services.workflow.destroy', [$service, $step]))->assertRedirect();
    expect($service->workflowSteps()->count())->toBe(0);
});

test('duplicate workflow order is rejected in both creation and update', function () {
    $service = ServiceType::factory()->create();
    ServiceWorkflowStep::factory()->for($service)->create(['step_order' => 1]);
    $second = ServiceWorkflowStep::factory()->for($service)->create(['step_order' => 2]);

    $this->postJson(route('services.workflow.store', $service), serviceMasterWorkflowPayload())
        ->assertUnprocessable()->assertJsonValidationErrors('step_order');
    $this->putJson(route('services.workflow.update', [$service, $second]), serviceMasterWorkflowPayload())
        ->assertUnprocessable()->assertJsonValidationErrors('step_order');
    expect($second->fresh()->step_order)->toBe(2);
});

test('workflow ordering is enforced by the database and scoped per service', function () {
    $service = ServiceType::factory()->create();
    ServiceWorkflowStep::factory()->for($service)->create();
    ServiceWorkflowStep::factory()->create();
    expect(fn () => ServiceWorkflowStep::factory()->for($service)->create())->toThrow(QueryException::class);
});

test('unsupported workflow responsibilities are rejected', function (string $role) {
    $service = ServiceType::factory()->create();
    $this->postJson(route('services.workflow.store', $service), serviceMasterWorkflowPayload(['role_key' => $role]))
        ->assertUnprocessable()->assertJsonValidationErrors('role_key');
})->with(['mahasiswa', 'kepala_penalaran', 'kepala_kewirausahaan', 'kepala_konseling', 'unknown']);

test('workflow steps are ordered by configured step order', function () {
    $service = ServiceType::factory()->create();
    foreach ([3, 1, 2] as $order) {
        ServiceWorkflowStep::factory()->for($service)->create(['step_order' => $order]);
    }
    expect($service->workflowSteps()->pluck('step_order')->all())->toBe([1, 2, 3]);
});

test('representative seeds belong to the correct divisions and retain differing workflows', function () {
    $this->seed([DivisionSeeder::class, ServiceMasterSeeder::class]);
    expect(ServiceType::count())->toBe(8)->and(ServiceRequirement::count())->toBe(14)->and(ServiceWorkflowStep::count())->toBe(18);
    foreach (['PROP' => 'PMB', 'PINJAM' => 'PMB', 'PKM' => 'PMB', 'PREST' => 'PMB', 'P2MW' => 'KWI', 'INKUB' => 'KWI', 'KONSEL' => 'KAL', 'ALUMNI' => 'KAL'] as $code => $division) {
        expect(ServiceType::where('code', $code)->firstOrFail()->division->code)->toBe($division);
    }
    foreach (['PROP', 'P2MW'] as $code) {
        expect(ServiceType::where('code', $code)->firstOrFail()->workflowSteps()->pluck('role_key')->all())
            ->toBe(['super_admin', 'kepala_bagian', 'kepala_lpka']);
    }
    expect(ServiceType::where('code', 'PINJAM')->firstOrFail()->workflowSteps()->pluck('role_key')->all())
        ->toBe(['super_admin', 'kepala_bagian']);
    $counseling = ServiceType::where('code', 'KONSEL')->firstOrFail();
    expect($counseling->is_confidential)->toBeTrue()->and($counseling->allow_guest)->toBeFalse()
        ->and($counseling->workflowSteps()->pluck('role_key')->all())->toBe(['kepala_bagian'])
        ->and(ServiceType::confidential()->pluck('code')->all())->toBe(['KONSEL']);
    expect(ServiceType::where('code', 'PROP')->firstOrFail()->requirements()->pluck('is_required')->all())->toBe([true, true, true, false]);
    expect(Role::count())->toBe(4)->and(Role::where('name', 'kepala_bagian')->count())->toBe(1);
});

test('repeated seeding preserves administrator configuration including removed children', function () {
    $this->seed([DivisionSeeder::class, ServiceMasterSeeder::class]);
    $service = ServiceType::where('code', 'PROP')->firstOrFail();
    $service->update(['name' => 'Konfigurasi Institusi', 'is_active' => false]);
    $service->requirements()->firstOrFail()->delete();
    $service->workflowSteps()->firstOrFail()->update(['name' => 'Tahap Institusi']);
    $this->seed(ServiceMasterSeeder::class);
    expect(ServiceType::count())->toBe(8)->and($service->fresh()->name)->toBe('Konfigurasi Institusi')
        ->and($service->fresh()->is_active)->toBeFalse()->and($service->requirements()->count())->toBe(3)
        ->and($service->workflowSteps()->firstOrFail()->name)->toBe('Tahap Institusi');
});

test('phase two migrations remain scoped to service configuration tables', function () {
    foreach (glob(database_path('migrations/*create_service_*_table.php')) as $migration) {
        expect(file_get_contents($migration))->not->toContain("Schema::create('submissions'")
            ->not->toContain("Schema::create('submission_approvals'");
    }
    expect(Schema::hasTable('submission_approvals'))->toBeTrue();
});
