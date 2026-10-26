<?php

use App\Actions\Reporting\SaveReportArchiveAction;
use App\Actions\Users\DeleteUserAccountAction;
use App\Actions\Users\SaveRolePermissionsAction;
use App\Livewire\Settings\DeleteUserForm;
use App\Models\AdministrativeDocumentEntry;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\ReportType;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\SubmissionApproval;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Dashboards\AdminOverviewQuery;
use App\Services\Users\UserRetention;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function mv4Admin(): User
{
    return User::factory()->create()->assignRole('super_admin');
}

test('management v4 displays true service totals and responsive profile entry points without the legacy accordion', function () {
    $admin = mv4Admin();
    ServiceType::factory()->count(2)->create();
    ServiceType::factory()->create(['is_active' => false]);
    $data = app(AdminOverviewQuery::class)->execute($admin);
    expect($data['total_services'])->toBe(3)->and($data['active_services'])->toBe(2);
    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Total pengajuan')->assertSee('Distribusi status');
    $this->get(route('services.index'))->assertOk()->assertSee('Konfigurasi profil khusus')->assertDontSee('v4-profile-card', false)->assertSee('Hapus layanan')->assertSee('Akses pengajuan')->assertDontSee('Konfigurasi awal LPJ, SK dan Kirim Surat');
});

test('service access filtering uses actual internal guest account and external methods', function () {
    $admin = mv4Admin();
    $guest = ServiceType::factory()->create(['allow_guest' => true, 'name' => 'Guest unique service']);
    $account = ServiceType::factory()->create(['allow_guest' => false, 'name' => 'Account unique service']);
    $external = ServiceType::factory()->create(['name' => 'External unique service', 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://example.edu/form']);
    foreach (['guest' => $guest, 'account' => $account, 'external' => $external] as $access => $service) {
        $response = $this->actingAs($admin)->get(route('services.index', ['access' => $access]))->assertOk();
        expect($response->viewData('services')->pluck('id')->all())->toBe([$service->id]);
    }
    $this->get(route('services.index', ['access' => 'unknown']))->assertSessionHasErrors('access');
});

test('single profile setup requires real choices and does not touch legacy or other profiles', function (string $profile, string $value) {
    $admin = mv4Admin();
    $division = Division::factory()->create();
    $legacy = ServiceType::factory()->create(['code' => 'PINJAM']);
    $prest = ServiceType::factory()->create(['code' => 'PREST']);
    $before = [$legacy->fresh()->getAttributes(), $prest->fresh()->getAttributes()];
    $this->actingAs($admin)->get(route('services.profiles.create', $profile))->assertOk()->assertSee('Konfigurasi');
    $this->post(route('services.profiles.store', $profile), [])->assertSessionHasErrors($profile.'_division');
    $payload = [$profile.'_division' => $division->code, $profile.'_workflow' => 'division', 'sk_requirement' => 'Permohonan organisasi'];
    $this->post(route('services.profiles.store', $profile), $payload)->assertSessionHasNoErrors();
    $service = ServiceType::where('form_profile', $value)->sole();
    expect(ServiceType::count())->toBe(3)->and($service->division_id)->toBe($division->id);
    expect($service->requirements()->count())->toBe(1)->and($service->workflowSteps()->where('role_key', 'kepala_lpka')->exists())->toBeFalse();
    $this->post(route('services.profiles.store', $profile), $payload)->assertRedirect(route('services.edit', $service))->assertSessionHasNoErrors();
    $this->get(route('services.profiles.create', $profile))->assertRedirect(route('services.edit', $service));
    expect(ServiceType::count())->toBe(3)->and([$legacy->fresh()->getAttributes(), $prest->fresh()->getAttributes()])->toBe($before);
})->with(['sk' => ['sk', 'ORMAWA_SK'], 'letter' => ['correspondence', 'CORRESPONDENCE']]);

test('institution correspondence setup rejects conflicting ownership and retains its no approval flow', function () {
    $admin = mv4Admin();
    $division = Division::factory()->create();
    $this->actingAs($admin)->post(route('services.profiles.store', 'correspondence'), ['correspondence_institution' => true, 'correspondence_division' => $division->code])->assertSessionHasErrors('correspondence_division');
    $this->post(route('services.profiles.store', 'correspondence'), ['correspondence_institution' => true])->assertSessionHasNoErrors();
    $service = ServiceType::where('form_profile', 'CORRESPONDENCE')->sole();
    expect($service->division_id)->toBeNull()->and($service->allow_guest)->toBeTrue()->and($service->workflowSteps()->count())->toBe(0);
});

test('valid correspondence can reactivate but cannot displace another available correspondence service', function () {
    $admin = mv4Admin();
    $this->actingAs($admin)->post(route('services.profiles.store', 'correspondence'), ['correspondence_institution' => true])->assertSessionHasNoErrors();
    $service = ServiceType::where('form_profile', 'CORRESPONDENCE')->sole();
    $this->post(route('services.lifecycle', [$service, 'deactivate']))->assertSessionHasNoErrors();
    expect($service->fresh()->is_active)->toBeFalse();
    $this->post(route('services.lifecycle', [$service, 'reactivate']))->assertSessionHasNoErrors();
    expect($service->fresh()->is_active)->toBeTrue();
    $other = ServiceType::factory()->create(['form_profile' => 'CORRESPONDENCE', 'is_active' => false, 'allow_guest' => true]);
    ServiceRequirement::factory()->create(['service_type_id' => $other->id, 'allowed_extensions' => ['pdf'], 'max_size_mb' => 20, 'is_required' => true]);
    $this->post(route('services.lifecycle', [$other, 'reactivate']))->assertSessionHasErrors('service');
    expect($other->fresh()->is_active)->toBeFalse()->and($service->fresh()->is_active)->toBeTrue();
    $this->get(route('services.edit', $other))->assertOk()->assertSee('Layanan Kirim Surat lain masih tersedia.');
});

test('service deletion requires confirmation blocks dependencies and preserves historical bytes and audits', function () {
    Storage::fake('submissions');
    $admin = mv4Admin();
    $unused = ServiceType::factory()->create();
    $this->actingAs($admin)->post(route('services.lifecycle', [$unused, 'delete']))->assertSessionHasErrors('confirm_change');
    $this->post(route('services.lifecycle', [$unused, 'delete']), ['confirm_change' => 1])->assertSessionHasNoErrors();
    expect($unused->fresh())->toBeNull();
    $used = ServiceType::factory()->create();
    $submission = Submission::factory()->create(['service_type_id' => $used->id, 'division_id' => $used->division_id]);
    $file = SubmissionFile::factory()->create(['submission_id' => $submission->id]);
    Storage::disk('submissions')->put($file->file_path, 'private preserved bytes');
    $snapshot = $submission->fresh()->getAttributes();
    $auditIds = AuditLog::pluck('id')->all();
    $this->post(route('services.lifecycle', [$used, 'delete']), ['confirm_change' => 1])->assertSessionHasErrors('service');
    expect($submission->fresh()->getAttributes())->toBe($snapshot)->and($used->fresh())->not->toBeNull();
    expect(AuditLog::whereIn('id', $auditIds)->count())->toBe(count($auditIds));
    Storage::disk('submissions')->assertExists($file->file_path);
});

test('unused account deletion requires a named confirmation and retains its administrative audit', function () {
    $admin = mv4Admin();
    $subject = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($admin)->get(route('users.edit', $subject))->assertOk()->assertSee('HAPUS AKUN');
    $this->delete(route('users.destroy', $subject), ['confirm_name' => 'not the account', 'confirm_change' => 1])->assertSessionHasErrors('confirm_name');
    $this->delete(route('users.destroy', $subject), ['confirm_name' => $subject->name])->assertSessionHasErrors('confirm_change');
    $this->delete(route('users.destroy', $subject), ['confirm_name' => $subject->name, 'confirm_change' => 1])->assertRedirect(route('users.index'))->assertSessionHasNoErrors();
    expect($subject->fresh())->toBeNull();
    $audit = AuditLog::where('event', 'USER_DELETED')->sole();
    expect($audit->actor_user_id)->toBe($admin->id)->and($audit->subject_id)->toBe($subject->id)->and($audit->metadata)->toBe([]);
});

test('account deletion preserves historical submission approval file and audit attribution through deactivation', function () {
    Storage::fake('submissions');
    $admin = mv4Admin();
    $subject = User::factory()->create()->assignRole('mahasiswa');
    $submission = Submission::factory()->create(['user_id' => $subject->id]);
    $file = SubmissionFile::factory()->create(['submission_id' => $submission->id, 'uploaded_by' => $subject->id]);
    $approval = SubmissionApproval::factory()->create(['submission_id' => $submission->id, 'approver_id' => $subject->id]);
    Storage::disk('submissions')->put($file->file_path, 'original PDF bytes');
    $snapshots = [$submission->fresh()->getAttributes(), $file->fresh()->getAttributes(), $approval->fresh()->getAttributes()];
    $this->actingAs($admin)->delete(route('users.destroy', $subject), ['confirm_name' => $subject->name, 'confirm_change' => 1])->assertSessionHasNoErrors();
    expect($subject->fresh()->is_active)->toBeFalse();
    expect([$submission->fresh()->getAttributes(), $file->fresh()->getAttributes(), $approval->fresh()->getAttributes()])->toBe($snapshots);
    Storage::disk('submissions')->assertExists($file->file_path);
    expect(AuditLog::where('event', 'USER_SOFT_DELETED')->where('subject_id', $subject->id)->exists())->toBeTrue();
});

test('nullable historical references alone also force account retention', function (string $reference) {
    $admin = mv4Admin();
    $subject = User::factory()->create();
    match ($reference) {
        'approval' => SubmissionApproval::factory()->create(['approver_id' => $subject->id]),
        'file' => SubmissionFile::factory()->create(['uploaded_by' => $subject->id]),
        'audit' => app(AuditRecorder::class)->record('LOGIN', $subject),
    };
    $this->actingAs($admin)->delete(route('users.destroy', $subject), ['confirm_name' => $subject->name, 'confirm_change' => 1])->assertSessionHasNoErrors();
    expect($subject->fresh()->is_active)->toBeFalse()->and(app(UserRetention::class)->hasHistory($subject))->toBeTrue();
})->with(['approval', 'file', 'audit']);

test('all user foreign key history domains are explicitly covered by retention', function () {
    foreach (Schema::getTables(DB::getDriverName() === 'mysql' ? DB::connection()->getDatabaseName() : null) as $table) {
        foreach (Schema::getForeignKeys($table['name']) as $foreign) {
            if ($foreign['foreign_table'] === 'users' && $table['name'] !== 'passkeys') {
                foreach ($foreign['columns'] as $column) {
                    expect(UserRetention::HISTORICAL_REFERENCES[$table['name']] ?? [])->toContain($column);
                }
            }
        }
    }
});

test('the last capable administrator cannot be deleted even when other admins are inactive or unverified', function () {
    $admin = mv4Admin();
    User::factory()->create(['is_active' => false])->assignRole('super_admin');
    User::factory()->unverified()->create()->assignRole('super_admin');
    $this->actingAs($admin)->delete(route('users.destroy', $admin), ['confirm_name' => $admin->name, 'confirm_change' => 1])->assertSessionHasErrors('account');
    expect($admin->fresh()->is_active)->toBeTrue()->and(auth()->check())->toBeTrue();
});

test('self service historical deletion fails before logout and retains attribution', function () {
    $subject = User::factory()->create();
    Submission::factory()->create(['user_id' => $subject->id]);
    $this->actingAs($subject);
    Livewire::test(DeleteUserForm::class)->set('password', 'password')->call('deleteUser')->assertHasErrors('account');
    expect(auth()->id())->toBe($subject->id)->and($subject->fresh()->is_active)->toBeTrue();
});

test('account deletion audits and data changes roll back together', function () {
    $admin = mv4Admin();
    $subject = User::factory()->create();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->once()->andThrow(new RuntimeException('audit failure'));
    expect(fn () => app(DeleteUserAccountAction::class)->execute($admin, $subject, $subject->name))->toThrow(RuntimeException::class);
    expect($subject->fresh()->is_active)->toBeTrue();
});

test('role counts include real assignments and permission editor uses readable groups', function () {
    $admin = mv4Admin();
    User::factory()->count(2)->create()->each->assignRole('mahasiswa');
    $page = $this->actingAs($admin)->get(route('users.index'))->assertOk()->assertSee('Jumlah akun per role');
    expect($page->viewData('roleCounts')['mahasiswa'])->toBe(2)->and($page->viewData('roleCounts')['super_admin'])->toBe(1);
    $this->get(route('users.access'))->assertOk()->assertSee('Persetujuan &amp; Persuratan', false)->assertSee('Penting')->assertSee('Simpan hak akses');
});

test('permission changes validate confirmation registered web permissions and last admin capability', function () {
    $admin = mv4Admin();
    $before = Role::findByName('super_admin')->permissions->pluck('name')->sort()->values()->all();
    $this->actingAs($admin)->put(route('users.permissions', 'mahasiswa'), ['permissions' => ['invented-permission'], 'confirm_change' => 1])->assertSessionHasErrors('permissions.0');
    $this->put(route('users.permissions', 'mahasiswa'), ['permissions' => ['view-submission']])->assertSessionHasErrors('confirm_change');
    $this->put(route('users.permissions', 'super_admin'), ['permissions' => ['view-submission'], 'confirm_change' => 1])->assertSessionHasErrors('permissions');
    expect(Role::findByName('super_admin')->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe($before);
    $this->put(route('users.permissions', 'super_admin'), ['permissions' => array_values(array_diff($before, ['manage-settings'])), 'confirm_change' => 1])->assertSessionHasErrors('permissions');
    $this->put(route('users.permissions', 'mahasiswa'), ['permissions' => ['view-submission'], 'confirm_change' => 1])->assertRedirect(route('users.access'))->assertSessionHasNoErrors();
    expect(Role::findByName('mahasiswa')->fresh()->permissions->pluck('name')->all())->toBe(['view-submission']);
    expect(AuditLog::where('event', 'ROLE_PERMISSIONS_UPDATED')->sole()->metadata)->toBe(['to_role' => 'mahasiswa']);
});

test('self deletion with another capable administrator deactivates safely and ends the session', function () {
    $admin = mv4Admin();
    $other = mv4Admin();
    $this->actingAs($admin)->delete(route('users.destroy', $admin), ['confirm_name' => $admin->name, 'confirm_change' => 1])->assertRedirect(route('login'));
    expect($admin->fresh()->is_active)->toBeFalse()->and($other->fresh()->is_active)->toBeTrue()->and(auth()->check())->toBeFalse();
    expect(AuditLog::where('event', 'USER_SOFT_DELETED')->where('actor_user_id', $admin->id)->exists())->toBeTrue();
});

test('permission editing requires both capabilities and leaves policies authoritative', function () {
    $admin = mv4Admin();
    $admin->roles->first()->revokePermissionTo('manage-settings');
    $this->actingAs($admin->fresh())->get(route('users.access'))->assertOk()->assertSee('Tampilan baca saja');
    $this->put(route('users.permissions', 'mahasiswa'), ['permissions' => [], 'confirm_change' => 1])->assertForbidden();
    $student = User::factory()->create()->assignRole('mahasiswa')->givePermissionTo(['manage-users', 'manage-settings']);
    $this->actingAs($student)->delete(route('users.destroy', $admin), ['confirm_name' => $admin->name, 'confirm_change' => 1])->assertForbidden();
    $this->put(route('users.permissions', 'super_admin'), ['permissions' => [], 'confirm_change' => 1])->assertForbidden();
});

test('failed permission audit rolls back grants and clears permission caches', function () {
    $admin = mv4Admin();
    $before = Role::findByName('mahasiswa')->permissions->pluck('name')->sort()->values()->all();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->once()->andThrow(new RuntimeException('audit failure'));
    expect(fn () => app(SaveRolePermissionsAction::class)->execute($admin, 'mahasiswa', ['view-submission']))->toThrow(RuntimeException::class);
    expect(Role::findByName('mahasiswa')->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe($before);
});

test('workflow queue filters remain inside division and confidentiality boundaries', function () {
    $division = Division::factory()->create();
    $head = User::factory()->create(['division_id' => $division->id])->assignRole('kepala_bagian');
    $service = ServiceType::factory()->create(['division_id' => $division->id]);
    $step = ServiceWorkflowStep::factory()->for($service)->create(['role_key' => 'kepala_bagian']);
    $own = Submission::factory()->create(['title' => 'Target own queue', 'service_type_id' => $service->id, 'division_id' => $division->id, 'current_workflow_step_id' => $step->id, 'status' => 'IN_REVIEW']);
    $foreign = Submission::factory()->create(['title' => 'Foreign private queue', 'current_workflow_step_id' => $step->id, 'status' => 'IN_REVIEW']);
    $this->actingAs($head)->get(route('workflow.queue', ['status' => 'IN_REVIEW', 'q' => 'Target']))->assertOk()->assertSee($own->title)->assertDontSee($foreign->title);
    $this->get(route('workflow.queue', ['q' => '%']))->assertOk()->assertDontSee($own->title);
    $this->get(route('workflow.queue', ['status' => 'COMPLETED']))->assertOk()->assertDontSee($own->title);
    $completed = Submission::factory()->create(['title' => 'Completed own division', 'service_type_id' => $service->id, 'division_id' => $division->id, 'status' => 'COMPLETED', 'current_workflow_step_id' => null]);
    $this->get(route('workflow.queue', ['scope' => 'all', 'status' => 'COMPLETED']))->assertOk()->assertSee($completed->title)->assertDontSee($own->title)->assertDontSee('Foreign queue');
    $this->get(route('workflow.queue', ['status' => 'DRAFT']))->assertSessionHasErrors('status');
});

test('new management operations deny guests and stale revoked administrators', function () {
    $subject = User::factory()->create();
    $this->delete(route('users.destroy', $subject), ['confirm_name' => $subject->name, 'confirm_change' => 1])->assertRedirect(route('login'));
    $admin = mv4Admin();
    $admin->roles->first()->revokePermissionTo('manage-users');
    expect(fn () => app(DeleteUserAccountAction::class)->execute($admin, $subject, $subject->name))->toThrow(AuthorizationException::class);
    expect($subject->fresh())->not->toBeNull();
});

test('granting capabilities never bypasses student private file and administrative role boundaries', function () {
    Storage::fake('submissions');
    $admin = mv4Admin();
    $student = User::factory()->create()->assignRole('mahasiswa');
    $file = SubmissionFile::factory()->create();
    $this->actingAs($admin)->put(route('users.permissions', 'mahasiswa'), ['permissions' => Permission::where('guard_name', 'web')->pluck('name')->all(), 'confirm_change' => 1])->assertSessionHasNoErrors();
    $this->actingAs($student->fresh())->get(route('submissions.files.download', $file))->assertForbidden();
    $this->get(route('users.index'))->assertForbidden();
    $this->get(route('report-archives.index'))->assertForbidden();
    $this->get(route('services.index'))->assertForbidden();
});

test('report archive presentation shows real latest version uploader and authorized division filters', function () {
    Storage::fake('report_archives');
    $admin = mv4Admin();
    $division = Division::factory()->create();
    $foreign = Division::factory()->create();
    $type = ReportType::create(['code' => 'V4REPORT', 'name' => 'Laporan uji V4', 'is_active' => true]);
    $payload = ['title' => 'Arsip actual version', 'report_type_id' => $type->id, 'division_id' => $division->id, 'year' => 2026,
        'reporting_period_type' => 'ANNUAL', 'period' => 'Tahun 2026', 'is_active' => true,
        'file' => UploadedFile::fake()->createWithContent('first.pdf', "%PDF-1.7\n1 0 obj\n<<>>\nendobj\n%%EOF")];
    $archive = app(SaveReportArchiveAction::class)->execute(null, $admin, $payload);
    $payload['file'] = UploadedFile::fake()->createWithContent('next.pdf', "%PDF-1.7\n1 0 obj\n<<>>\nendobj\n%%EOF");
    app(SaveReportArchiveAction::class)->execute($archive, $admin, $payload);
    $head = User::factory()->create(['division_id' => $division->id])->assignRole('kepala_bagian');
    $response = $this->actingAs($head)->get(route('report-archives.index', ['year' => 2026, 'division_id' => $division->id]))->assertOk()->assertSee('Versi 2')->assertSee($admin->name);
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $links = (new DOMXPath($document))->query('//a[@href="'.route('report-archives.show', $archive).'"][normalize-space(.)="Lihat & unduh"]');
    expect($links->length)->toBe(1);
    expect($response->viewData('archives')->total())->toBe(1);
    $this->get(route('report-archives.index', ['division_id' => $foreign->id]))->assertSessionHasErrors('division_id');
    expect($archive->files()->count())->toBe(2);
});

test('administrative archive division filter only narrows authorized historical submissions', function () {
    $admin = mv4Admin();
    $divisions = Division::factory()->count(2)->create();
    foreach ($divisions as $division) {
        $service = ServiceType::factory()->create(['division_id' => $division->id, 'form_profile' => 'ORMAWA_SK']);
        $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id, 'allowed_extensions' => ['pdf'], 'max_size_mb' => 20, 'is_required' => true]);
        $submission = Submission::factory()->create(['service_type_id' => $service->id, 'division_id' => $division->id, 'form_profile' => 'ORMAWA_SK', 'status' => 'COMPLETED', 'title' => 'Arsip bagian '.$division->code]);
        $file = SubmissionFile::factory()->create(['submission_id' => $submission->id, 'service_requirement_id' => $requirement->id]);
        $output = $submission->outputFiles()->create(['uploaded_by' => $admin->id, 'output_code' => 'SK_KEPENGURUSAN', 'original_name' => 'SK.pdf', 'stored_name' => 'sk.pdf', 'file_path' => 'submission-outputs/'.$submission->id.'/sk.pdf', 'mime_type' => 'application/pdf', 'file_size' => 128, 'version' => 1, 'is_current' => true, 'is_released' => false, 'document_number' => 'SK/'.$submission->id, 'document_date' => '2026-10-19']);
        AdministrativeDocumentEntry::create(['submission_id' => $submission->id, 'submission_output_file_id' => $output->id, 'kind' => 'SK_KEPENGURUSAN', 'document_date' => '2026-10-19', 'created_by' => $admin->id]);
    }
    $own = $divisions->first();
    $foreign = $divisions->last();
    $page = $this->actingAs($admin)->get(route('administrative-archive.index', ['division_id' => $own->id]))->assertOk();
    expect($page->viewData('entries')->total())->toBe(1)->and($page->viewData('entries')->first()->submission->division_id)->toBe($own->id);
    $head = User::factory()->create(['division_id' => $own->id])->assignRole('kepala_bagian');
    $this->actingAs($head)->get(route('administrative-archive.index', ['division_id' => $foreign->id]))->assertSessionHasErrors('division_id');
    $response = $this->get(route('administrative-archive.index'))->assertOk();
    expect($response->viewData('divisions')->pluck('id')->all())->toBe([$own->id]);
});
