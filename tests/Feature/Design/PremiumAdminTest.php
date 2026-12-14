<?php

use App\Actions\Services\ChangeServiceLifecycleAction;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\SubmissionApproval;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

test('admin creates a validated account with one official role and an unverified email', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->get(route('users.create'))->assertOk();
    $division = Division::factory()->create();
    $payload = ['name' => 'New reviewer', 'email' => 'new.reviewer@example.test', 'password' => 'secure-password-987', 'password_confirmation' => 'secure-password-987', 'role' => 'kepala_bagian', 'division_id' => $division->id, 'is_active' => 1, 'confirm_change' => 1];
    $this->post(route('users.store'), $payload)->assertSessionHasNoErrors();
    $created = User::where('email', $payload['email'])->sole();
    expect($created->hasRole('kepala_bagian'))->toBeTrue()->and($created->division_id)->toBe($division->id)
        ->and($created->email_verified_at)->toBeNull()->and(Hash::check($payload['password'], $created->password))->toBeTrue();
    $this->post(route('users.store'), $payload)->assertSessionHasErrors('email');
    $payload['email'] = 'other@example.test';
    $payload['division_id'] = null;
    $this->post(route('users.store'), $payload)->assertSessionHasErrors('division_id');
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->get(route('users.create'))->assertForbidden();
    $this->post(route('users.store'), $payload)->assertForbidden();
});

test('delete removes an unused configured service atomically while deactivation retains configuration', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $service = ServiceType::factory()->create();
    $requirement = ServiceRequirement::factory()->for($service)->create();
    $step = ServiceWorkflowStep::factory()->for($service)->create();
    $this->actingAs($admin)->post(route('services.lifecycle', [$service, 'deactivate']))->assertSessionHasNoErrors();
    expect($service->fresh()->is_active)->toBeFalse()->and($requirement->fresh())->not->toBeNull()->and($step->fresh())->not->toBeNull();
    $this->post(route('services.lifecycle', [$service, 'delete']), ['confirm_change' => 1])->assertSessionHasNoErrors();
    expect($service->fresh())->toBeNull()->and($requirement->fresh())->toBeNull()->and($step->fresh())->toBeNull();
    expect(AuditLog::where('event', 'SERVICE_CONFIGURATION_DELETED')->count())->toBeGreaterThanOrEqual(3);
});

test('historical user deletion is a true soft delete and preserves attributed approvals and audits', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $subject = User::factory()->create()->assignRole('kepala_lpka');
    $approval = SubmissionApproval::factory()->create(['approver_id' => $subject->id]);
    $before = $approval->fresh()->getAttributes();
    $this->actingAs($admin)->delete(route('users.destroy', $subject), ['confirm_name' => $subject->name, 'confirm_change' => 1])->assertSessionHasNoErrors();
    $this->assertSoftDeleted('users', ['id' => $subject->id]);
    expect(User::find($subject->id))->toBeNull()->and(User::withTrashed()->findOrFail($subject->id)->canAccessApplication())->toBeFalse()
        ->and($approval->fresh()->getAttributes())->toBe($before)->and($approval->fresh()->approver->name)->toBe($subject->name);
    expect(AuditLog::where('event', 'USER_SOFT_DELETED')->sole()->subject_id)->toBe($subject->id);
    $this->get(route('users.index'))->assertDontSee($subject->email);
    $this->get(route('users.index', ['status' => 'deleted']))->assertOk()->assertSee($subject->email)->assertSee('Terhapus (retensi)');
    $this->get(route('users.edit', $subject))->assertNotFound();
    auth()->logout();
    $this->post(route('login.store'), ['email' => $subject->email, 'password' => 'password'])->assertSessionHasErrors('email');
});

test('last admin deletion fails and unused accounts are actually removed without deleting their audit', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->delete(route('users.destroy', $admin), ['confirm_name' => $admin->name, 'confirm_change' => 1])->assertSessionHasErrors('account');
    $this->assertNotSoftDeleted('users', ['id' => $admin->id]);
    $subject = User::factory()->create()->assignRole('mahasiswa');
    $this->delete(route('users.destroy', $subject), ['confirm_name' => $subject->name, 'confirm_change' => 1])->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('users', ['id' => $subject->id]);
    expect(AuditLog::where('event', 'USER_DELETED')->where('subject_id', $subject->id)->exists())->toBeTrue();
});

test('all submissions tab includes completed authorized work but excludes confidential data and drafts', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $completed = Submission::factory()->create(['status' => 'COMPLETED']);
    Submission::factory()->create(['status' => 'DRAFT']);
    Submission::factory()->create(['status' => 'COMPLETED', 'is_confidential' => true]);
    $response = $this->actingAs($admin)->get(route('workflow.queue', ['scope' => 'all']))->assertOk();
    expect($response->viewData('submissions')->pluck('id')->all())->toBe([$completed->id]);
    expect(DB::table('submissions')->count())->toBe(3);
});

test('configured historical service cannot be deleted and failed audit rolls back unused configuration cleanup', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $service = ServiceType::factory()->create();
    Submission::factory()->create(['service_type_id' => $service->id, 'division_id' => $service->division_id]);
    $this->actingAs($admin)->post(route('services.lifecycle', [$service, 'delete']), ['confirm_change' => 1])->assertSessionHasErrors('service');
    expect($service->fresh())->not->toBeNull();
    $unused = ServiceType::factory()->create();
    $requirement = ServiceRequirement::factory()->for($unused)->create();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('audit unavailable'));
    expect(fn () => app(ChangeServiceLifecycleAction::class)->execute($admin, $unused, 'delete'))->toThrow(RuntimeException::class);
    expect($unused->fresh())->not->toBeNull()->and($requirement->fresh())->not->toBeNull();
});
