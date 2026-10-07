<?php

use App\Actions\Integrations\LinkExternalIdentityAction;
use App\Actions\Submissions\CreateSubmissionAction;
use App\Actions\Submissions\RejectSubmissionAction;
use App\Actions\Submissions\RequestSubmissionRevisionAction;
use App\Actions\Submissions\VerifySubmissionAction;
use App\Contracts\Integrations\AlumniInformationProvider;
use App\Contracts\Integrations\CampusSsoProvider;
use App\Contracts\Integrations\MessagingProvider;
use App\Contracts\Integrations\StudentInformationProvider;
use App\DTOs\Integrations\AlumniData;
use App\DTOs\Integrations\IntegrationResult;
use App\DTOs\Integrations\OutboundMessage;
use App\DTOs\Integrations\SsoIdentity;
use App\DTOs\Integrations\StudentData;
use App\Exceptions\IntegrationExecutionFailed;
use App\Integrations\DisabledIntegrationProvider;
use App\Integrations\Fakes\FakeAlumniInformationProvider;
use App\Integrations\Fakes\FakeCampusSsoProvider;
use App\Integrations\Fakes\FakeMessagingProvider;
use App\Integrations\Fakes\FakeStudentInformationProvider;
use App\Jobs\Integrations\SendSubmissionEmail;
use App\Jobs\Integrations\SyncExternalProfile;
use App\Mail\SubmissionUpdateMail;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\ExternalIdentity;
use App\Models\IntegrationLog;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\Integrations\IntegrationLogRecorder;
use App\Services\Integrations\IntegrationQuery;
use App\Services\Integrations\IntegrationRegistry;
use App\Services\Integrations\IntegrationRunner;
use App\Services\Integrations\SubmissionEmailDispatcher;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

function integrationActor(string $role = 'super_admin'): User
{
    return User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null])->assignRole($role);
}

function integrationFake(string $key): void
{
    config(['integrations.'.$key.'.enabled' => true, 'integrations.'.$key.'.driver' => 'fake']);
}

function integrationSubmission(bool $confidential = false): Submission
{
    $student = integrationActor('mahasiswa');
    $service = ServiceType::factory()->create(['is_confidential' => $confidential]);
    $step = $service->workflowSteps()->create(['step_order' => 1, 'role_key' => $confidential ? 'kepala_bagian' : 'super_admin', 'name' => 'Pemeriksaan', 'is_required' => true]);
    $submission = Submission::factory()->create(['user_id' => $student->id, 'service_type_id' => $service->id, 'division_id' => $service->division_id,
        'status' => 'SUBMITTED', 'current_workflow_step_id' => $step->id, 'is_confidential' => $confidential, 'title' => 'PRIVATE SUBMISSION TITLE', 'description' => 'PRIVATE DESCRIPTION']);
    $submission->histories()->create(['action' => 'SUBMITTED', 'to_status' => 'SUBMITTED']);

    return $submission;
}

function integrationLog(string $key = 'siakad', ?User $actor = null, ?User $subject = null): IntegrationLog
{
    return app(IntegrationLogRecorder::class)->start($key, $key === 'siakad' ? 'student_lookup' : 'alumni_lookup', hash('sha256', Str::uuid()), $subject, $actor);
}

beforeEach(function () {
    Http::preventStrayRequests();
    Mail::fake();
});

test('campus contracts resolve safely disabled and perform no HTTP requests by default', function () {
    $registry = app(IntegrationRegistry::class);
    foreach (['siakad', 'sso', 'tracer', 'whatsapp'] as $key) {
        expect($registry->state($key)->enabled)->toBeFalse()->and($registry->state($key)->configured)->toBeFalse();
    }
    foreach ([StudentInformationProvider::class, AlumniInformationProvider::class, CampusSsoProvider::class, MessagingProvider::class] as $contract) {
        expect(app($contract))->toBeInstanceOf(DisabledIntegrationProvider::class);
    }
    expect(app(StudentInformationProvider::class)->findStudentByNim('NOT LOGGED'))->toBeNull()
        ->and(app(AlumniInformationProvider::class)->findAlumniByNim('NOT LOGGED'))->toBeNull()
        ->and(app(CampusSsoProvider::class)->verifyAssertion('SECRET ASSERTION'))->toBeNull()
        ->and(app(MessagingProvider::class)->sendMessage(new OutboundMessage('PRIVATE PHONE', hash('sha256', 'notice')))->status)->toBe('SKIPPED');
    Http::assertNothingSent();
    Mail::assertNothingSent();
});

test('unknown drivers enabled flags and missing institutional credentials fail closed', function () {
    foreach (['siakad', 'sso', 'tracer', 'whatsapp'] as $key) {
        config(['integrations.'.$key.'.enabled' => true, 'integrations.'.$key.'.driver' => 'unknown-secret-driver']);
        expect(app(IntegrationRegistry::class)->state($key)->enabled)->toBeFalse()->and(app(IntegrationRegistry::class)->state($key)->driver)->toBe('unavailable');
    }
    $this->actingAs(integrationActor())->get(route('integrations.index'))->assertOk()->assertDontSee('unknown-secret-driver')->assertSee('Belum dikonfigurasi');
    Http::assertNothingSent();
});

test('fake drivers cannot be activated outside the automated test environment', function (string $environment) {
    integrationFake('siakad');
    integrationFake('sso');
    integrationFake('tracer');
    integrationFake('whatsapp');
    $original = app()->environment();
    app()->instance('env', $environment);
    try {
        foreach (['siakad', 'sso', 'tracer', 'whatsapp'] as $key) {
            expect(app(IntegrationRegistry::class)->state($key)->enabled)->toBeFalse();
        }
        expect(app(StudentInformationProvider::class))->toBeInstanceOf(DisabledIntegrationProvider::class);
    } finally {
        app()->instance('env', $original);
    }
})->with(['local', 'production']);

test('fake student and alumni providers return typed optional data and unknown identities safely', function () {
    integrationFake('siakad');
    integrationFake('tracer');
    $student = new StudentData('STUDENT-1', name: 'PRIVATE STUDENT', academicStatus: 'active');
    $alumnus = new AlumniData('ALUMNI-1', verified: true);
    app(FakeStudentInformationProvider::class)->add($student);
    app(FakeAlumniInformationProvider::class)->add($alumnus);
    expect(app(StudentInformationProvider::class)->findStudentByNim('STUDENT-1'))->toBe($student)
        ->and($student->faculty)->toBeNull()->and($student->cohort)->toBeNull()
        ->and(app(AlumniInformationProvider::class)->findAlumniByNim('ALUMNI-1'))->toBe($alumnus)
        ->and(app(StudentInformationProvider::class)->findStudentByNim('UNKNOWN'))->toBeNull();
    expect(IntegrationLog::count())->toBe(0);
    Http::assertNothingSent();
});

test('fake SSO assertions produce typed identities without changing local users or roles', function () {
    integrationFake('sso');
    $user = integrationActor('mahasiswa');
    $before = $user->fresh()->getAttributes();
    $identity = new SsoIdentity('campus', 'PRIVATE SUBJECT', email: $user->email);
    app(FakeCampusSsoProvider::class)->add('SECRET ASSERTION', $identity);
    expect(app(CampusSsoProvider::class)->verifyAssertion('SECRET ASSERTION'))->toBe($identity)
        ->and(app(CampusSsoProvider::class)->verifyAssertion('INVALID'))->toBeNull()
        ->and($user->fresh()->getAttributes())->toBe($before)->and($user->fresh()->getRoleNames()->all())->toBe(['mahasiswa']);
    expect(ExternalIdentity::count())->toBe(0);
});

test('disabled SSO preserves existing local login and active account rules', function () {
    config(['integrations.sso.enabled' => true, 'integrations.sso.driver' => 'unavailable']);
    $user = User::factory()->create(['password' => 'local-password'])->assignRole('mahasiswa');
    $this->post(route('login'), ['email' => $user->email, 'password' => 'local-password'])->assertSessionHasNoErrors()->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    expect(ExternalIdentity::count())->toBe(0);
    Http::assertNothingSent();
});

test('identity mappings are administrator controlled unique idempotent and cannot escalate roles', function () {
    $admin = integrationActor();
    $student = integrationActor('mahasiswa');
    $identity = new SsoIdentity('campus', 'Opaque-Subject');
    $action = app(LinkExternalIdentityAction::class);
    $first = $action->execute($admin, $student, $identity);
    expect($action->execute($admin, $student, $identity)->id)->toBe($first->id)
        ->and($student->fresh()->getRoleNames()->all())->toBe(['mahasiswa'])->and($student->fresh()->externalIdentities()->count())->toBe(1)
        ->and(AuditLog::where('event', 'EXTERNAL_IDENTITY_LINKED')->count())->toBe(1);
    $other = integrationActor('mahasiswa');
    expect(fn () => $action->execute($admin, $other, $identity))->toThrow(HttpException::class);
    expect(ExternalIdentity::count())->toBe(1);
    expect(fn () => ExternalIdentity::create(['provider' => 'campus', 'external_subject' => 'Opaque-Subject', 'user_id' => $other->id]))->toThrow(QueryException::class);
    $action->execute($admin, $student, new SsoIdentity('campus', 'opaque-subject'));
    expect(ExternalIdentity::count())->toBe(2);
    expect(fn () => $first->update(['external_subject' => 'changed']))->toThrow(LogicException::class);
    expect(fn () => $first->delete())->toThrow(LogicException::class);
});

test('non administrators and revoked identity mapping permission cannot link an external account', function () {
    $student = integrationActor('mahasiswa');
    expect(fn () => app(LinkExternalIdentityAction::class)->execute($student, $student, new SsoIdentity('campus', 'subject')))->toThrow(AuthorizationException::class);
    $admin = integrationActor();
    $admin->roles()->first()->revokePermissionTo('manage-users');
    expect(fn () => app(LinkExternalIdentityAction::class)->execute($admin, $student, new SsoIdentity('campus', 'subject')))->toThrow(AuthorizationException::class);
});

test('fake messaging uses a fixed template and deduplicates delivery keys without network activity', function () {
    integrationFake('whatsapp');
    $message = new OutboundMessage('PRIVATE PHONE', hash('sha256', 'repeat-key'));
    $provider = app(MessagingProvider::class);
    expect($provider->sendMessage($message)->status)->toBe('SUCCESS')->and($provider->sendMessage($message)->status)->toBe('SUCCESS');
    expect(app(FakeMessagingProvider::class)->messages)->toHaveCount(1);
    expect(fn () => new OutboundMessage('PRIVATE PHONE', hash('sha256', 'key'), 'arbitrary private body'))->toThrow(InvalidArgumentException::class);
    Http::assertNothingSent();
});

test('Super Admin status and log pages never render raw configuration secrets or payloads', function () {
    config(['integrations.siakad.token' => 'SECRET API TOKEN', 'integrations.sso.client_secret' => 'SECRET CLIENT PASSWORD',
        'integrations.siakad.base_url' => 'https://private.example.test/?token=SECRET-URL', 'mail.mailers.smtp.password' => 'SECRET SMTP PASSWORD']);
    $log = integrationLog();
    DB::table('integration_logs')->where('id', $log->id)->update(['metadata' => json_encode(['token' => 'SECRET RAW PAYLOAD', 'email' => 'private-person@example.test', 'found' => true]), 'error_code' => 'SECRET ERROR TOKEN']);
    $this->actingAs(integrationActor());
    foreach ([route('integrations.index'), route('integrations.logs.show', $log)] as $url) {
        $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertDontSee('SECRET API TOKEN')->assertDontSee('SECRET CLIENT PASSWORD')
            ->assertDontSee('SECRET SMTP PASSWORD')->assertDontSee('SECRET-URL')->assertDontSee('SECRET RAW PAYLOAD')->assertDontSee('SECRET ERROR TOKEN')->assertDontSee('private-person@example.test');
    }
    $this->get(route('integrations.index'))->assertSee('Integrasi eksternal')->assertDontSee('Minta pemeriksaan');
});

test('internal integration administration and direct log URLs reject other roles even with settings permission', function (string $role) {
    $actor = integrationActor($role)->givePermissionTo('manage-settings');
    $log = integrationLog();
    $this->actingAs($actor)->get(route('integrations.index'))->assertForbidden();
    $this->get(route('integrations.logs.show', $log))->assertForbidden();
    $this->post(route('integrations.sync'), ['user_id' => $actor->id, 'integration' => 'siakad', 'request_id' => Str::uuid()->toString()])->assertForbidden();
    $this->get(route('dashboard'))->assertOk()->assertDontSee('href="'.route('integrations.index').'"', false);
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('guests cannot access integration pages logs or actions', function () {
    $log = integrationLog();
    foreach ([route('integrations.index'), route('integrations.logs.show', $log)] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
    $this->post(route('integrations.sync'))->assertRedirect(route('login'));
});

test('inactive mixed role and capability revoked administrators fail integration authorization', function () {
    $admin = integrationActor();
    $admin->roles()->first()->revokePermissionTo('manage-settings');
    $this->actingAs($admin)->get(route('integrations.index'))->assertForbidden();
    $admin->givePermissionTo('manage-settings')->assignRole('mahasiswa');
    expect(Gate::forUser($admin)->allows('manageIntegrations'))->toBeFalse();
    $admin->syncRoles('super_admin');
    $head = integrationActor('kepala_bagian')->assignRole('super_admin');
    expect(Gate::forUser($head)->allows('manageIntegrations'))->toBeFalse();
    $admin->update(['is_active' => false]);
    expect(Gate::forUser($admin)->allows('manageIntegrations'))->toBeFalse();
});

test('manual lookup is queued idempotent audited and never overwrites account data', function (string $key) {
    integrationFake($key);
    Bus::fake();
    $admin = integrationActor();
    $subject = User::factory()->create(['nim' => 'PRIVATE NIM', 'name' => 'Local profile'])->assignRole('mahasiswa');
    $before = $subject->fresh()->getAttributes();
    app(FakeStudentInformationProvider::class)->add(new StudentData('PRIVATE NIM', name: 'External profile', email: 'private-external@example.test', academicStatus: 'active'));
    app(FakeAlumniInformationProvider::class)->add(new AlumniData('PRIVATE NIM', name: 'External profile', verified: true));
    $request = ['integration' => $key, 'user_id' => $subject->id, 'request_id' => Str::uuid()->toString()];
    $this->actingAs($admin)->post(route('integrations.sync'), $request)->assertSessionHasNoErrors()->assertRedirect();
    $this->post(route('integrations.sync'), $request)->assertSessionHasNoErrors();
    Bus::assertDispatchedTimes(SyncExternalProfile::class, 1);
    expect(IntegrationLog::count())->toBe(1)->and(AuditLog::where('event', 'INTEGRATION_SYNC_REQUESTED')->count())->toBe(1);
    $log = IntegrationLog::first();
    $job = new SyncExternalProfile($log->id);
    app()->call([$job, 'handle']);
    app()->call([$job, 'handle']);
    expect($log->fresh()->status)->toBe('SUCCESS')->and($log->fresh()->attempt_count)->toBe(1)->and($log->fresh()->metadata)->toBe(['found' => true])
        ->and($subject->fresh()->getAttributes())->toBe($before)->and($subject->fresh()->getRoleNames()->all())->toBe(['mahasiswa']);
    expect(IntegrationLog::all()->toJson())->not->toContain('PRIVATE NIM')->not->toContain('External profile')->not->toContain('private-external@example.test');
    expect(serialize($job))->not->toContain('PRIVATE NIM')->not->toContain('private-external@example.test');
    Http::assertNothingSent();
})->with(['siakad', 'tracer']);

test('disabled providers unknown identifiers and missing account NIM produce safe lookup states', function () {
    $admin = integrationActor();
    $subject = User::factory()->create(['nim' => 'UNKNOWN'])->assignRole('mahasiswa');
    $disabled = integrationLog(actor: $admin, subject: $subject);
    app()->call([new SyncExternalProfile($disabled->id), 'handle']);
    expect($disabled->fresh()->status)->toBe('SKIPPED')->and($disabled->fresh()->error_code)->toBe('DISABLED');
    integrationFake('siakad');
    $unknown = integrationLog(actor: $admin, subject: $subject);
    app()->call([new SyncExternalProfile($unknown->id), 'handle']);
    expect($unknown->fresh()->status)->toBe('SUCCESS')->and($unknown->fresh()->metadata)->toBe(['found' => false]);
    $subject->update(['nim' => null]);
    $missing = integrationLog(actor: $admin, subject: $subject);
    app()->call([new SyncExternalProfile($missing->id), 'handle']);
    expect($missing->fresh()->status)->toBe('SKIPPED')->and($missing->fresh()->error_code)->toBe('IDENTIFIER_UNAVAILABLE');
    Http::assertNothingSent();
});

test('queued lookup rechecks authorization and account availability at execution time', function () {
    integrationFake('siakad');
    $admin = integrationActor();
    $subject = User::factory()->create(['nim' => 'PRIVATE'])->assignRole('mahasiswa');
    $log = integrationLog(actor: $admin, subject: $subject);
    $admin->update(['is_active' => false]);
    app()->call([new SyncExternalProfile($log->id), 'handle']);
    expect($log->fresh()->error_code)->toBe('AUTHORIZATION_REVOKED');
    $admin->update(['is_active' => true]);
    $subject->update(['is_active' => false]);
    $log = integrationLog(actor: $admin, subject: $subject);
    app()->call([new SyncExternalProfile($log->id), 'handle']);
    expect($log->fresh()->error_code)->toBe('SUBJECT_UNAVAILABLE');
});

test('manual sync rejects unavailable providers and unsafe form fields without external calls', function () {
    Bus::fake();
    $subject = User::factory()->create(['nim' => 'PRIVATE'])->assignRole('mahasiswa');
    $request = ['integration' => 'siakad', 'user_id' => $subject->id, 'request_id' => Str::uuid()->toString()];
    $this->actingAs(integrationActor())->post(route('integrations.sync'), $request)->assertSessionHasErrors('integration');
    integrationFake('siakad');
    $this->post(route('integrations.sync'), $request + ['role' => 'super_admin', 'token' => 'SECRET TOKEN'])->assertSessionHasErrors(['role', 'token']);
    $this->post(route('integrations.sync'), array_replace($request, ['request_id' => 'bad']))->assertSessionHasErrors('request_id');
    expect(IntegrationLog::count())->toBe(0);
    Bus::assertNothingDispatched();
    Http::assertNothingSent();
});

test('integration runner retries boundedly and discards sensitive exception messages and causes', function () {
    $log = integrationLog();
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        try {
            app(IntegrationRunner::class)->execute($log->id, fn () => throw new RuntimeException('SECRET API KEY PRIVATE RESPONSE private@example.test'));
            $this->fail('Expected a sanitized execution failure.');
        } catch (IntegrationExecutionFailed $exception) {
            expect($exception->getPrevious())->toBeNull()->and($exception->getMessage())->not->toContain('SECRET')->not->toContain('private@example.test');
        }
        expect($log->fresh()->attempt_count)->toBe($attempt)->and($log->fresh()->reserved_until)->toBeNull();
    }
    expect($log->fresh()->status)->toBe('FAILED')->and($log->fresh()->error_code)->toBe('PROVIDER_ERROR')->and($log->fresh()->finished_at)->not->toBeNull();
    app(IntegrationRunner::class)->execute($log->id, fn () => throw new RuntimeException('Should not execute again'));
    expect($log->fresh()->attempt_count)->toBe(3)->and($log->fresh()->toJson())->not->toContain('SECRET')->not->toContain('PRIVATE RESPONSE');
});

test('running leases and completed jobs prevent simultaneous or repeated execution', function () {
    $log = integrationLog();
    $log->update(['reserved_until' => now()->addSeconds(45)]);
    app(IntegrationRunner::class)->execute($log->id, fn () => throw new RuntimeException('Duplicate execution'));
    expect($log->fresh()->attempt_count)->toBe(0);
    $log->update(['reserved_until' => now()->subSecond()]);
    app(IntegrationRunner::class)->execute($log->id, fn () => new IntegrationResult(found: false));
    app(IntegrationRunner::class)->execute($log->id, fn () => throw new RuntimeException('Duplicate execution'));
    expect($log->fresh()->status)->toBe('SUCCESS')->and($log->fresh()->attempt_count)->toBe(1);
});

test('jobs use finite retries timeouts and safe terminal failure callbacks', function (string $jobClass) {
    $log = integrationLog();
    $job = new $jobClass($log->id);
    expect($job->tries)->toBe(3)->and($job->timeout)->toBe(30)->and($job->backoff())->toBe([30, 120])->and($job->queue)->toBe('integrations');
    $job->failed(new RuntimeException('SECRET FAILED JOB BODY'));
    expect($log->fresh()->status)->toBe('FAILED')->and($log->fresh()->error_code)->toBe('JOB_FAILED')->and($log->fresh()->toJson())->not->toContain('SECRET FAILED JOB BODY');
})->with([SyncExternalProfile::class, SendSubmissionEmail::class]);

test('integration logs use allowlisted metadata immutable deletion and read only routes', function () {
    $log = app(IntegrationLogRecorder::class)->start('siakad', 'student_lookup', hash('sha256', 'redaction'), metadata: ['found' => true, 'token' => 'SECRET', 'nim' => 'PRIVATE NIM', 'event' => 'arbitrary']);
    expect($log->metadata)->toBe(['found' => true]);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
    $this->actingAs(integrationActor())->put('/dashboard/integrations/logs/'.$log->id, ['metadata' => ['token' => 'SECRET']])->assertStatus(405);
    $this->delete('/dashboard/integrations/logs/'.$log->id)->assertStatus(405);
    expect(fn () => app(IntegrationLogRecorder::class)->start('unknown-secret', 'raw-secret-operation', hash('sha256', 'x')))->toThrow(InvalidArgumentException::class);
});

test('log filters pagination and status queries are bounded and authorization safe', function () {
    $actor = integrationActor();
    for ($i = 0; $i < 34; $i++) {
        integrationLog()->update(['status' => 'SUCCESS', 'finished_at' => now()]);
    }
    $failed = integrationLog('tracer');
    app(IntegrationLogRecorder::class)->fail($failed->id, 'PROVIDER_ERROR');
    $this->actingAs($actor)->get(route('integrations.index', ['integration' => 'tracer', 'status' => 'FAILED', 'operation' => 'alumni_lookup', 'date_from' => now()->toDateString(), 'date_to' => now()->toDateString()]))->assertOk()->assertViewHas('logs', fn ($logs) => $logs->total() === 1);
    DB::enableQueryLog();
    $data = app(IntegrationQuery::class)->execute($actor, []);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($data['logs']->count())->toBe(30)->and($data['logs']->total())->toBe(35)->and($queries)->toBeLessThan(20);
    $this->get(route('integrations.index', ['integration' => 'unknown']))->assertSessionHasErrors('integration');
    $this->get(route('integrations.index', ['date_from' => 'invalid']))->assertSessionHasErrors('date_from');
});

test('workflow email is disabled by default and existing database notifications still work', function () {
    Bus::fake();
    $submission = integrationSubmission();
    $actor = integrationActor();
    app(VerifySubmissionAction::class)->execute($submission, $actor);
    expect($submission->fresh()->status)->toBe('COMPLETED')->and($submission->user->notifications()->count())->toBe(1)->and(IntegrationLog::count())->toBe(0);
    Bus::assertNotDispatched(SendSubmissionEmail::class);
    Mail::assertNothingSent();
});

test('submission received and terminal decisions queue minimal email notices after commit', function () {
    config(['integrations.email.enabled' => true]);
    Bus::fake();
    $student = integrationActor('mahasiswa');
    $service = ServiceType::factory()->create();
    $service->workflowSteps()->create(['step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Pemeriksaan', 'is_required' => true]);
    $submission = app(CreateSubmissionAction::class)->execute($service, ['title' => 'PRIVATE TITLE'], [], $student, true);
    Bus::assertDispatchedTimes(SendSubmissionEmail::class, 1);
    $log = IntegrationLog::first();
    expect($log->metadata)->toBe(['event' => 'submitted']);
    app(VerifySubmissionAction::class)->execute($submission, integrationActor());
    Bus::assertDispatchedTimes(SendSubmissionEmail::class, 2);
    expect(IntegrationLog::orderBy('id')->pluck('metadata')->all())->toBe([['event' => 'submitted'], ['event' => 'completed']]);
});

test('email scheduling respects rollbacks and deduplicates repeated business event envelopes', function () {
    config(['integrations.email.enabled' => true]);
    Bus::fake();
    $submission = integrationSubmission();
    DB::beginTransaction();
    app(SubmissionEmailDispatcher::class)->schedule($submission, 'submitted');
    Bus::assertNothingDispatched();
    DB::rollBack();
    Bus::assertNothingDispatched();
    expect(IntegrationLog::count())->toBe(0);
    app(SubmissionEmailDispatcher::class)->schedule($submission, 'submitted');
    app(SubmissionEmailDispatcher::class)->schedule($submission, 'submitted');
    app(SubmissionEmailDispatcher::class)->schedule($submission, 'review_required');
    Bus::assertDispatchedTimes(SendSubmissionEmail::class, 1);
    expect(IntegrationLog::count())->toBe(1);
});

test('email content and queue payload do not contain confidential fields files notes or identifiers', function () {
    config(['integrations.email.enabled' => true]);
    Bus::fake();
    $submission = integrationSubmission(true);
    $submission->comments()->create(['visibility' => 'INTERNAL', 'body' => 'PRIVATE INTERNAL COMMENT']);
    app(SubmissionEmailDispatcher::class)->schedule($submission, 'revision_requested');
    $log = IntegrationLog::first();
    $job = new SendSubmissionEmail($log->id);
    app()->call([$job, 'handle']);
    app()->call([$job, 'handle']);
    Mail::assertSent(SubmissionUpdateMail::class, 1);
    $body = (new SubmissionUpdateMail)->render();
    expect($body)->toContain('Masuk ke akun')->not->toContain('PRIVATE SUBMISSION TITLE')->not->toContain('PRIVATE DESCRIPTION')->not->toContain('PRIVATE INTERNAL COMMENT')->not->toContain($submission->tracking_code);
    expect((new SubmissionUpdateMail)->attachments)->toBe([]);
    expect(serialize($job))->not->toContain($submission->user->email)->not->toContain($submission->title);
    expect($log->fresh()->status)->toBe('SUCCESS')->and($log->fresh()->attempt_count)->toBe(1);
});

test('disabled email and revoked or unverified recipients are skipped without sending', function (string $condition) {
    config(['integrations.email.enabled' => true]);
    Bus::fake();
    $submission = integrationSubmission();
    app(SubmissionEmailDispatcher::class)->schedule($submission, 'completed');
    $log = IntegrationLog::first();
    if ($condition === 'disabled') {
        config(['integrations.email.enabled' => false]);
    } else {
        if ($condition === 'inactive') {
            $submission->user->update(['is_active' => false]);
        } else {
            $submission->user->forceFill(['email_verified_at' => null])->save();
        }
    }
    app()->call([new SendSubmissionEmail($log->id), 'handle']);
    expect($log->fresh()->status)->toBe('SKIPPED');
    Mail::assertNothingSent();
})->with(['disabled', 'inactive', 'unverified']);

test('email dispatch failures cannot roll back committed workflow history decisions or notifications', function () {
    config(['integrations.email.enabled' => true]);
    $submission = integrationSubmission();
    $actor = integrationActor();
    Bus::shouldReceive('dispatch')->once()->andThrow(new RuntimeException('SECRET QUEUE CREDENTIAL'));
    app(VerifySubmissionAction::class)->execute($submission, $actor);
    expect($submission->fresh()->status)->toBe('COMPLETED')->and($submission->approvals()->count())->toBe(1)
        ->and($submission->histories()->where('action', 'COMPLETED')->count())->toBe(1)->and($submission->user->notifications()->count())->toBe(1);
    expect(IntegrationLog::first()->status)->toBe('FAILED')->and(IntegrationLog::first()->error_code)->toBe('QUEUE_UNAVAILABLE')->and(IntegrationLog::first()->toJson())->not->toContain('SECRET QUEUE CREDENTIAL');
});

test('email transport failures are sanitized and preserve already completed business state', function () {
    config(['integrations.email.enabled' => true]);
    Bus::fake();
    $submission = integrationSubmission();
    app(VerifySubmissionAction::class)->execute($submission, integrationActor());
    $log = IntegrationLog::first();
    Mail::shouldReceive('mailer')->andThrow(new RuntimeException('SECRET SMTP TOKEN PRIVATE RESPONSE'));
    expect(fn () => app()->call([new SendSubmissionEmail($log->id), 'handle']))->toThrow(IntegrationExecutionFailed::class);
    expect($submission->fresh()->status)->toBe('COMPLETED')->and($submission->approvals()->count())->toBe(1)->and($log->fresh()->status)->toBe('PENDING')->and($log->fresh()->error_code)->toBe('PROVIDER_ERROR');
    expect($log->fresh()->toJson())->not->toContain('SECRET SMTP TOKEN')->not->toContain('PRIVATE RESPONSE');
});

test('SMTP readiness enforces TLS and local array transport cannot look operational in production', function () {
    config(['integrations.email.enabled' => true, 'integrations.email.mailer' => 'smtp', 'mail.mailers.smtp.require_tls' => false, 'queue.default' => 'database']);
    expect(app(IntegrationRegistry::class)->state('email')->enabled)->toBeFalse();
    config(['mail.mailers.smtp.require_tls' => true, 'mail.mailers.smtp.verify_peer' => false]);
    expect(app(IntegrationRegistry::class)->state('email')->enabled)->toBeFalse();
    config(['mail.mailers.smtp.verify_peer' => true, 'mail.mailers.smtp.auto_tls' => false]);
    expect(app(IntegrationRegistry::class)->state('email')->enabled)->toBeFalse();
    config(['mail.mailers.smtp.auto_tls' => true, 'mail.mailers.smtp.url' => 'smtp://secret@example.test']);
    expect(app(IntegrationRegistry::class)->state('email')->enabled)->toBeFalse();
    config(['mail.mailers.smtp.url' => null]);
    expect(app(IntegrationRegistry::class)->state('email')->enabled)->toBeTrue();
    config(['queue.default' => 'sync']);
    expect(app(IntegrationRegistry::class)->state('email')->enabled)->toBeFalse()->and(app(IntegrationRegistry::class)->state('email')->configured)->toBeTrue();
    config(['integrations.email.mailer' => 'array']);
    $original = app()->environment();
    app()->instance('env', 'production');
    try {
        expect(app(IntegrationRegistry::class)->state('email')->enabled)->toBeFalse();
    } finally {
        app()->instance('env', $original);
    }
    expect(config('mail.mailers.smtp.timeout'))->toBe(10)->and(config('integrations.http.verify'))->toBeTrue()->and(config('integrations.http.allow_redirects'))->toBeFalse()->and(config('integrations.http.https_only'))->toBeTrue();
});

test('revision and rejection queue generic applicant emails without exposing decision notes', function (string $event) {
    config(['integrations.email.enabled' => true]);
    Bus::fake();
    $submission = integrationSubmission();
    $actor = integrationActor();
    if ($event === 'revision_requested') {
        $requirement = ServiceRequirement::factory()->create(['service_type_id' => $submission->service_type_id]);
        app(RequestSubmissionRevisionAction::class)->execute($submission, $actor, 'PRIVATE REVIEW REASON', [$requirement->id]);
    } else {
        app(RejectSubmissionAction::class)->execute($submission, $actor, 'PRIVATE REVIEW REASON');
    }
    Bus::assertDispatchedTimes(SendSubmissionEmail::class, 1);
    $log = IntegrationLog::first();
    expect($log->metadata)->toBe(['event' => $event])->and($log->toJson())->not->toContain('PRIVATE REVIEW REASON');
    app()->call([new SendSubmissionEmail($log->id), 'handle']);
    Mail::assertSent(SubmissionUpdateMail::class, 1);
    expect((new SubmissionUpdateMail)->render())->not->toContain('PRIVATE REVIEW REASON');
})->with(['revision_requested', 'rejected']);

test('manual sync is rate limited and does not queue excess requests', function () {
    integrationFake('siakad');
    Bus::fake();
    $subject = User::factory()->create(['nim' => 'PRIVATE'])->assignRole('mahasiswa');
    $this->actingAs(integrationActor());
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('integrations.sync'), ['integration' => 'siakad', 'user_id' => $subject->id, 'request_id' => Str::uuid()->toString()])->assertSessionHasNoErrors();
    }
    $this->post(route('integrations.sync'), ['integration' => 'siakad', 'user_id' => $subject->id, 'request_id' => Str::uuid()->toString()])->assertStatus(429);
    Bus::assertDispatchedTimes(SyncExternalProfile::class, 5);
    expect(IntegrationLog::count())->toBe(5);
});

test('idempotency keys cannot be reused for another operation or subject', function () {
    $key = hash('sha256', 'same-operation');
    $recorder = app(IntegrationLogRecorder::class);
    $first = $recorder->start('siakad', 'student_lookup', $key);
    expect($recorder->start('siakad', 'student_lookup', $key)->id)->toBe($first->id);
    expect(fn () => $recorder->start('tracer', 'alumni_lookup', $key))->toThrow(InvalidArgumentException::class);
    expect(fn () => $recorder->start('siakad', 'student_lookup', $key, integrationActor('mahasiswa')))->toThrow(InvalidArgumentException::class);
    expect(IntegrationLog::count())->toBe(1);
});

test('email verification revocation prevents pending administrator profile checks', function () {
    integrationFake('siakad');
    $actor = integrationActor();
    $subject = User::factory()->create(['nim' => 'PRIVATE'])->assignRole('mahasiswa');
    $log = integrationLog(actor: $actor, subject: $subject);
    $actor->forceFill(['email_verified_at' => null])->save();
    expect(Gate::forUser($actor)->allows('manageIntegrations'))->toBeFalse();
    app()->call([new SyncExternalProfile($log->id), 'handle']);
    expect($log->fresh()->status)->toBe('SKIPPED')->and($log->fresh()->error_code)->toBe('AUTHORIZATION_REVOKED');
});
