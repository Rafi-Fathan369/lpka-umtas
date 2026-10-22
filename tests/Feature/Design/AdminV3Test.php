<?php

use App\Actions\Users\AssignUserRoleAction;
use App\Actions\Users\SaveUserAccountAction;
use App\Livewire\Settings\DeleteUserForm;
use App\Livewire\Settings\Profile;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Dashboards\DashboardQuery;
use App\Services\ServiceMaster\ServiceManagementQuery;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function av3Admin(): User
{
    return User::factory()->create()->assignRole('super_admin');
}

function av3Dom(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

test('admin overview uses real totals readiness and own tasks without broadening confidential reads', function () {
    $admin = av3Admin();
    $service = ServiceType::factory()->create();
    ServiceWorkflowStep::factory()->for($service)->create();
    Submission::factory()->create(['service_type_id' => $service->id, 'division_id' => $service->division_id, 'status' => 'COMPLETED']);
    $data = app(DashboardQuery::class)->forUser($admin);
    expect($data['adminOverview']['active_services'])->toBe(1)->and($data['adminOverview']['users'])->toBe(User::count());
    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('PERLU TINDAKAN')->assertSee('Pengguna terdaftar')->assertSee('Menunggu pemeriksaan Anda');
    $admin->roles->first()->revokePermissionTo(['manage-users', 'manage-services']);
    $data = app(DashboardQuery::class)->forUser($admin->fresh());
    expect($data['adminOverview']['active_services'])->toBeNull()->and($data['adminOverview']['users'])->toBeNull();
});

test('service summary and filters follow existing readiness and preserve stored configuration', function () {
    $admin = av3Admin();
    $ready = ServiceType::factory()->create(['name' => 'Siap PMB']);
    ServiceWorkflowStep::factory()->for($ready)->create();
    $pending = ServiceType::factory()->create(['name' => 'Konfigurasi diperlukan']);
    ServiceType::factory()->create(['is_active' => false]);
    $external = ServiceType::factory()->create(['submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://example.edu/form']);
    $summary = app(ServiceManagementQuery::class)->summary();
    expect([$summary['total'], $summary['ready'], $summary['configuration'], $summary['inactive']])->toBe([4, 2, 1, 1]);
    $before = ServiceType::orderBy('id')->get()->map->getAttributes()->all();
    $this->actingAs($admin)->get(route('services.index', ['readiness' => 'configuration']))->assertOk()->assertSee($pending->name)->assertDontSee($ready->name)->assertDontSee($external->name);
    $this->get(route('services.index', ['q' => 'Siap', 'division_id' => $ready->division_id, 'status' => 'active', 'readiness' => 'ready']))->assertOk()->assertSee($ready->name)->assertDontSee($pending->name);
    $this->get(route('services.index', ['q' => '%']))->assertOk()->assertSee('Tidak ada layanan sesuai filter');
    expect(ServiceType::orderBy('id')->get()->map->getAttributes()->all())->toBe($before);
});

test('service stepper anchors preserve one settings form and configured workflow without inventing head steps', function () {
    $admin = av3Admin();
    $service = ServiceType::factory()->create();
    ServiceWorkflowStep::factory()->for($service)->create(['role_key' => 'super_admin', 'name' => 'Administrasi nyata', 'step_order' => 1]);
    ServiceWorkflowStep::factory()->for($service)->create(['role_key' => 'kepala_bagian', 'name' => 'Keputusan bagian nyata', 'step_order' => 2]);
    $response = $this->actingAs($admin)->get(route('services.edit', $service))->assertOk()->assertSee('Administrasi nyata')->assertSee('Keputusan bagian nyata');
    $dom = av3Dom($response->getContent());
    expect($dom->query('//nav[@aria-label="Tahap pengaturan layanan"]/a')->length)->toBe(4)
        ->and($dom->query('//details[contains(@class,"av3-workflow-stage")]')->length)->toBe(2);
    for ($number = 1; $number <= 5; $number++) {
        expect($dom->query('//*[@id="service-step-'.$number.'"]')->length)->toBe(1);
    }
    foreach (['is_active', 'is_public', 'allow_guest', 'is_confidential'] as $field) {
        expect($dom->query('//input[@name="'.$field.'"][@type="checkbox"][@form="service-settings-form"]')->length)->toBe(1);
    }
    expect($dom->query('//form[@id="service-settings-form"]//select[@name="division_id"]')->length)->toBe(1);
    $this->get(route('services.create'))->assertOk()->assertViewIs('service-master.create')->assertDontSee('data-premium-tabs', false);
});

test('running workflow displays current stage and recorded decisions without adding decision endpoints', function () {
    $admin = av3Admin();
    $service = ServiceType::factory()->create();
    $first = ServiceWorkflowStep::factory()->for($service)->create(['step_order' => 1, 'role_key' => 'super_admin']);
    $last = ServiceWorkflowStep::factory()->for($service)->create(['step_order' => 2, 'role_key' => 'kepala_lpka']);
    $submission = Submission::factory()->create(['service_type_id' => $service->id, 'division_id' => $service->division_id, 'status' => 'IN_REVIEW', 'current_workflow_step_id' => $last->id]);
    $submission->approvals()->create(['workflow_step_id' => $first->id, 'approver_id' => $admin->id, 'decision' => 'approved', 'decided_at' => now()]);
    $before = $submission->fresh()->getAttributes();
    $response = $this->actingAs($admin)->get(route('submissions.show', $submission))->assertOk()->assertSee('Keputusan terakhir: Disetujui')->assertSee('Tahap saat ini');
    $dom = av3Dom($response->getContent());
    expect($dom->query('//details[@data-workflow-current][@open]')->length)->toBe(1)
        ->and($dom->query('//div[@aria-label="Workflow dan keputusan tercatat"]//form')->length)->toBe(0)
        ->and($submission->fresh()->getAttributes())->toBe($before);
    $head = User::factory()->create()->assignRole('kepala_lpka');
    $submission->approvals()->create(['workflow_step_id' => $last->id, 'approver_id' => $head->id, 'decision' => 'revision_requested', 'decided_at' => now()]);
    $submission->update(['status' => 'REVISION_REQUIRED']);
    $this->get(route('submissions.show', $submission))->assertOk()->assertSee('Keputusan terakhir: Revisi diminta');
});

test('user list searches filters paginates and shows only administrative projections including logged login time', function () {
    $admin = av3Admin();
    $division = Division::factory()->create();
    $subject = User::factory()->create(['name' => 'Pengelola Resmi', 'division_id' => $division->id])->assignRole('kepala_bagian');
    app(AuditRecorder::class)->record('LOGIN', $subject, $subject);
    $filtered = $this->actingAs($admin)->get(route('users.index', ['q' => 'Resmi', 'role' => 'kepala_bagian', 'division_id' => $division->id, 'status' => 'active', 'verified' => 'yes']))->assertOk()->assertSee($subject->email)->assertSee('WIB')->assertHeader('Cache-Control', 'no-store, private');
    expect($filtered->viewData('users')->pluck('id')->all())->toBe([$subject->id]);
    User::factory()->count(23)->create();
    $response = $this->get(route('users.index'))->assertOk();
    expect($response->viewData('users')->count())->toBe(20)->and($response->viewData('users')->total())->toBe(25);
    $this->get(route('users.index', ['q' => '%']))->assertOk()->assertSee('Tidak ada akun sesuai filter');
    $subject->forceFill(['two_factor_secret' => 'SECRET-TWO-FACTOR', 'remember_token' => 'SECRET-REMEMBER'])->save();
    $this->get(route('users.show', $subject))->assertOk()->assertSee($subject->email)->assertDontSee('SECRET-')->assertDontSee($subject->password);
    $this->get(route('users.access'))->assertOk()->assertSee('manage-users')->assertSee('Kepala bagian');
});

test('account update audits allowed fields and email changes require fresh verification', function () {
    $admin = av3Admin();
    $subject = User::factory()->create()->assignRole('mahasiswa');
    $password = $subject->password;
    $this->actingAs($admin)->put(route('users.update', $subject), ['name' => 'Nama baru resmi', 'email' => 'new-official@example.test', 'phone' => '081234', 'nim' => '1234', 'is_active' => false, 'confirm_change' => true])->assertSessionHasNoErrors()->assertRedirect();
    expect($subject->fresh()->name)->toBe('Nama baru resmi')->and($subject->fresh()->email_verified_at)->toBeNull()
        ->and($subject->fresh()->is_active)->toBeFalse()->and($subject->fresh()->password)->toBe($password);
    expect(AuditLog::where('event', 'USER_PROFILE_ADMIN_UPDATED')->count())->toBe(1);
    $this->actingAs($subject->fresh())->get(route('dashboard'))->assertForbidden();
});

test('role changes are confirmed audited scoped and retain historical submission and approval rows', function () {
    $admin = av3Admin();
    $subject = User::factory()->create()->assignRole('mahasiswa');
    $division = Division::factory()->create();
    $submission = Submission::factory()->create(['user_id' => $subject->id, 'status' => 'COMPLETED']);
    $step = ServiceWorkflowStep::factory()->create(['service_type_id' => $submission->service_type_id]);
    $approval = $submission->approvals()->create(['workflow_step_id' => $step->id, 'approver_id' => $admin->id, 'decision' => 'approved', 'decided_at' => now()]);
    $approvalBefore = $approval->fresh()->getAttributes();
    $before = $submission->fresh()->getAttributes();
    $this->actingAs($admin)->post(route('users.role', $subject), ['role' => 'kepala_bagian', 'division_id' => $division->id])->assertSessionHasErrors('confirm_change');
    $this->post(route('users.role', $subject), ['role' => 'kepala_bagian', 'division_id' => $division->id, 'confirm_change' => true])->assertSessionHasNoErrors();
    expect($subject->fresh()->getRoleNames()->all())->toBe(['kepala_bagian'])->and($subject->fresh()->division_id)->toBe($division->id)
        ->and($submission->fresh()->getAttributes())->toBe($before)->and($approval->fresh()->getAttributes())->toBe($approvalBefore);
    $this->post(route('users.role', $subject), ['role' => 'mahasiswa', 'confirm_change' => true])->assertSessionHasNoErrors();
    expect($subject->fresh()->division_id)->toBeNull()->and(AuditLog::where('event', 'USER_ROLE_CHANGED')->count())->toBe(2);
});

test('last capable verified Super Admin cannot be disabled demoted or lose email verification', function (string $operation) {
    $admin = av3Admin();
    User::factory()->unverified()->create()->assignRole('super_admin');
    User::factory()->create(['is_active' => false])->assignRole('super_admin');
    $before = $admin->fresh()->getAttributes();
    if ($operation === 'role') {
        $this->actingAs($admin)->post(route('users.role', $admin), ['role' => 'mahasiswa', 'confirm_change' => true])->assertSessionHasErrors('account');
    } else {
        $this->actingAs($admin)->put(route('users.update', $admin), ['name' => $admin->name, 'email' => $operation === 'email' ? 'replacement@example.test' : $admin->email, 'is_active' => $operation === 'email', 'confirm_change' => true])->assertSessionHasErrors('account');
    }
    expect($admin->fresh()->getAttributes())->toBe($before)->and($admin->fresh()->hasRole('super_admin'))->toBeTrue();
})->with(['role', 'deactivate', 'email']);

test('second eligible administrator permits a change but the surviving administrator remains protected', function () {
    $first = av3Admin();
    $second = av3Admin();
    app(AssignUserRoleAction::class)->handle($first, $second, 'mahasiswa');
    expect($second->fresh()->hasRole('mahasiswa'))->toBeTrue();
    expect(fn () => app(AssignUserRoleAction::class)->handle($first, $first, 'mahasiswa'))->toThrow(ValidationException::class);
});

test('self service deletion cannot bypass last administrator protection', function () {
    $admin = av3Admin();
    $this->actingAs($admin);
    Livewire::test(DeleteUserForm::class)->set('password', 'password')->call('deleteUser')->assertHasErrors('account')->assertSee('Pertahankan setidaknya satu Super Admin');
    expect($admin->fresh())->not->toBeNull();
    $this->assertAuthenticatedAs($admin);
});

test('self service email changes preserve an eligible administrator while ordinary name changes still work', function () {
    $admin = av3Admin();
    $admin->update(['phone' => '081234567890']);
    $this->actingAs($admin);
    Livewire::test(Profile::class)->set('email', 'replacement@example.test')->call('updateProfileInformation')->assertHasErrors('account')->assertSee('Pertahankan setidaknya satu Super Admin');
    expect($admin->fresh()->email)->toBe($admin->email)->and($admin->fresh()->hasVerifiedEmail())->toBeTrue();
    Livewire::test(Profile::class)->set('name', 'Administrator resmi')->call('updateProfileInformation')->assertHasNoErrors();
    expect($admin->fresh()->name)->toBe('Administrator resmi');
});

test('an unverified administrator can still correct their name without changing the recovery email', function () {
    $admin = User::factory()->unverified()->create(['phone' => '081234567890'])->assignRole('super_admin');
    $this->actingAs($admin);
    Livewire::test(Profile::class)->set('name', 'Nama administratif resmi')->call('updateProfileInformation')->assertHasNoErrors();
    expect($admin->fresh()->name)->toBe('Nama administratif resmi')->and($admin->fresh()->email)->toBe($admin->email)
        ->and($admin->fresh()->email_verified_at)->toBeNull();
});

test('role changes reject unsupported roles and missing inactive or forged divisions', function (string $variant) {
    $admin = av3Admin();
    $subject = User::factory()->create()->assignRole('mahasiswa');
    $data = ['role' => 'kepala_bagian', 'confirm_change' => true];
    if ($variant === 'inactive') {
        $data['division_id'] = Division::factory()->create(['is_active' => false])->id;
    }
    if ($variant === 'missing-id') {
        $data['division_id'] = 999999;
    }
    if ($variant === 'new-role') {
        $data['role'] = 'kepala_penalaran';
    }
    $this->actingAs($admin)->post(route('users.role', $subject), $data)->assertSessionHasErrors();
    expect($subject->fresh()->hasRole('mahasiswa'))->toBeTrue();
})->with(['missing', 'inactive', 'missing-id', 'new-role']);

test('other roles cannot manage users or services even with directly granted administrative capabilities', function (string $role) {
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null])->assignRole($role)->givePermissionTo(['manage-users', 'manage-services']);
    $subject = User::factory()->create();
    $this->actingAs($actor)->get(route('users.index'))->assertForbidden();
    $this->get(route('users.show', $subject))->assertForbidden();
    $this->get(route('users.edit', $subject))->assertForbidden();
    $this->get(route('users.access'))->assertForbidden();
    $this->post(route('users.role', $subject), ['role' => 'super_admin', 'confirm_change' => true])->assertForbidden();
    $this->post(route('users.reset-password', $subject), ['confirm_change' => true])->assertForbidden();
    $this->get(route('services.index'))->assertForbidden();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('password reset uses the broker only and does not return tokens or alter the password', function () {
    Notification::fake();
    $admin = av3Admin();
    $subject = User::factory()->create()->assignRole('mahasiswa');
    $password = $subject->password;
    $response = $this->actingAs($admin)->post(route('users.reset-password', $subject), ['confirm_change' => true])->assertSessionHasNoErrors()->assertRedirect();
    Notification::assertSentTo($subject, ResetPassword::class, function (ResetPassword $notification) use ($response, $subject): bool {
        $response->assertDontSee($notification->token);
        expect(DB::table('password_reset_tokens')->where('email', $subject->email)->value('token'))->not->toBe($notification->token);

        return true;
    });
    expect($subject->fresh()->password)->toBe($password)->and(AuditLog::where('event', 'USER_PASSWORD_RESET_REQUESTED')->count())->toBe(1);
    $this->post(route('users.reset-password', $subject), ['confirm_change' => true])->assertSessionHasErrors('account');
});

test('account administration cannot inject credentials verification roles or access confidential documents', function () {
    Storage::fake('submissions');
    $admin = av3Admin();
    $subject = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($admin)->put(route('users.update', $subject), ['name' => $subject->name, 'email' => $subject->email, 'is_active' => true, 'confirm_change' => true, 'password' => 'forged', 'email_verified_at' => now()->toDateTimeString(), 'role' => 'super_admin'])->assertSessionHasErrors(['password', 'email_verified_at', 'role']);
    $service = ServiceType::factory()->create(['is_confidential' => true]);
    $submission = Submission::factory()->create(['user_id' => $subject->id, 'division_id' => $service->division_id, 'service_type_id' => $service->id, 'is_confidential' => true]);
    $file = SubmissionFile::factory()->create(['submission_id' => $submission->id]);
    $this->get(route('users.show', $subject))->assertOk()->assertDontSee($submission->title)->assertDontSee($file->original_name);
    $this->get(route('submissions.show', $submission))->assertForbidden();
    $this->get(route('submissions.files.download', $file))->assertForbidden();
});

test('revoked or stale inactive actors and unauthenticated accounts cannot use management endpoints', function () {
    $subject = User::factory()->create();
    $this->get(route('users.index'))->assertRedirect(route('login'));
    $admin = av3Admin();
    DB::table('users')->where('id', $admin->id)->update(['is_active' => false]);
    expect(fn () => app(SaveUserAccountAction::class)->execute($admin, $subject, ['name' => 'Not saved', 'email' => $subject->email, 'is_active' => true]))->toThrow(AuthorizationException::class);
    $admin->refresh()->update(['is_active' => true]);
    $admin->roles->first()->revokePermissionTo('manage-users');
    $this->actingAs($admin->fresh())->get(route('users.index'))->assertForbidden();
});

test('failed audit writes roll back account and role mutations', function (string $operation) {
    $admin = av3Admin();
    $subject = User::factory()->create()->assignRole('mahasiswa');
    $before = $subject->fresh()->getAttributes();
    $auditCount = AuditLog::count();
    $recorder = Mockery::mock(AuditRecorder::class);
    $recorder->shouldReceive('record')->andThrow(new RuntimeException('Simulated audit write failure'));
    app()->instance(AuditRecorder::class, $recorder);
    $mutation = $operation === 'role'
        ? fn () => app(AssignUserRoleAction::class)->handle($admin, $subject, 'kepala_lpka')
        : fn () => app(SaveUserAccountAction::class)->execute($admin, $subject, ['name' => 'Changed', 'email' => $subject->email, 'is_active' => false]);
    expect($mutation)->toThrow(RuntimeException::class)
        ->and($subject->fresh()->getAttributes())->toBe($before)
        ->and($subject->fresh()->getRoleNames()->all())->toBe(['mahasiswa'])
        ->and(AuditLog::count())->toBe($auditCount);
})->with(['role', 'account']);
