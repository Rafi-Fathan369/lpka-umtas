<?php

use App\Actions\InternalTasks\CreateInternalTaskAction;
use App\Actions\InternalTasks\TransitionInternalTaskAction;
use App\Enums\InternalTaskStatus;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\InternalTask;
use App\Models\InternalTaskFileVersion;
use App\Models\OutgoingDocumentEntry;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Backup\BackupFailure;
use App\Services\Backup\BackupFileReferences;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function v2TaskPdf(string $name = 'draft.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
}

function v2TaskData(User $assignee): array
{
    return ['title' => 'Surat permohonan ADUM privat', 'instructions' => 'Instruksi rahasia penugasan', 'destination_office' => 'ADUM', 'assigned_to' => $assignee->id];
}

function v2ReviewTask(InternalTask $task, User $staff): InternalTask
{
    $action = app(TransitionInternalTaskAction::class);
    $action->execute($task, $staff, 'start');
    $action->execute($task, $staff, 'upload', ['file' => v2TaskPdf()]);

    return $action->execute($task, $staff, 'submit');
}

beforeEach(function () {
    Storage::fake('submissions');
    $this->travelTo(CarbonImmutable::parse('2026-10-09 03:00:00', 'UTC'));
    $this->head = User::factory()->create()->assignRole('kepala_lpka');
    $this->staff = User::factory()->create()->assignRole('super_admin');
    $this->otherStaff = User::factory()->create()->assignRole('super_admin');
});

test('assignment creation targets one authorized admin and notification opens through the existing notification system', function () {
    $this->actingAs($this->head)->get(route('internal-tasks.create'))->assertOk()->assertSee($this->staff->name);
    $this->post(route('internal-tasks.store'), v2TaskData($this->staff) + ['file' => v2TaskPdf('instruction.pdf')])->assertRedirect()->assertSessionHasNoErrors();
    $task = InternalTask::sole();
    expect($task->issued_by)->toBe($this->head->id)->and($task->assigned_to)->toBe($this->staff->id)->and($task->status)->toBe(InternalTaskStatus::ASSIGNED)
        ->and($this->staff->notifications()->count())->toBe(1)->and($this->otherStaff->notifications()->count())->toBe(0);
    $notification = $this->staff->notifications()->sole();
    $this->actingAs($this->staff)->post(route('notifications.open', $notification->id))->assertRedirect(route('internal-tasks.show', $task));
    expect($notification->fresh()->read_at)->not->toBeNull();
    $this->get(route('internal-tasks.show', $task))->assertOk()->assertSee($task->instructions)->assertHeader('Cache-Control', 'no-store, private');
    $this->actingAs($this->otherStaff)->get(route('internal-tasks.index'))->assertOk()->assertDontSee($task->title);
    $this->get(route('internal-tasks.show', $task))->assertForbidden();
    $this->get(route('internal-tasks.files.download', $task->files()->sole()))->assertForbidden();
    $this->post(route('notifications.open', $notification->id))->assertNotFound();
});

test('only the issuing head and selected staff can access task or files despite direct permissions', function (string $role) {
    $task = app(CreateInternalTaskAction::class)->execute($this->head, v2TaskData($this->staff) + ['file' => v2TaskPdf()]);
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null])->assignRole($role);
    $actor->givePermissionTo(['view-submission', 'verify-submission', 'approve-head-submission', 'manage-settings']);
    $this->actingAs($actor)->get(route('internal-tasks.show', $task))->assertForbidden();
    $this->get(route('internal-tasks.files.download', $task->files()->sole()))->assertForbidden();
    $this->post(route('internal-tasks.transition', [$task, 'start']))->assertForbidden();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka', 'super_admin']);

test('guest and unverified accounts cannot enter private task routes', function () {
    $task = app(CreateInternalTaskAction::class)->execute($this->head, v2TaskData($this->staff));
    $this->get(route('internal-tasks.show', $task))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->unverified()->create()->assignRole('super_admin'))->get(route('internal-tasks.index'))->assertRedirect(route('verification.notice'));
});

test('invalid recipients and forged server fields cannot create assignments', function (string $invalid) {
    $recipient = User::factory()->create()->assignRole('super_admin');
    if ($invalid === 'inactive') {
        $recipient->update(['is_active' => false]);
    }
    if ($invalid === 'unverified') {
        $recipient->forceFill(['email_verified_at' => null])->save();
    }
    if ($invalid === 'revoked') {
        $recipient->roles()->first()->revokePermissionTo('verify-submission');
    }
    if ($invalid === 'mixed') {
        $recipient->assignRole('mahasiswa');
    }
    if ($invalid === 'head') {
        $recipient->assignRole('kepala_lpka');
    }
    $this->actingAs($this->head)->post(route('internal-tasks.store'), v2TaskData($recipient))->assertSessionHasErrors('assigned_to');
    expect(InternalTask::count())->toBe(0);
})->with(['inactive', 'unverified', 'revoked', 'mixed', 'head']);

test('client status and owner injection is rejected and ordinary task file history mutation is blocked', function () {
    $this->actingAs($this->head)->post(route('internal-tasks.store'), v2TaskData($this->staff) + ['status' => 'COMPLETED', 'issued_by' => $this->staff->id])->assertSessionHasErrors(['status', 'issued_by']);
    $task = app(CreateInternalTaskAction::class)->execute($this->head, v2TaskData($this->staff) + ['file' => v2TaskPdf()]);
    expect(fn () => $task->update(['title' => 'Rewrite']))->toThrow(LogicException::class);
    expect(fn () => $task->files()->sole()->update(['is_current' => false]))->toThrow(LogicException::class);
    expect(fn () => $task->histories()->sole()->delete())->toThrow(LogicException::class);
    $this->actingAs($this->staff)->post(route('internal-tasks.transition', [$task, 'start']), ['status' => 'APPROVED'])->assertSessionHasErrors('status');
    expect($task->fresh()->status)->toBe(InternalTaskStatus::ASSIGNED);
});

test('draft revision human approval explicit physical delivery completion and archive retain every private version', function () {
    $task = app(CreateInternalTaskAction::class)->execute($this->head, v2TaskData($this->staff) + ['file' => v2TaskPdf('instruction.pdf')]);
    $this->actingAs($this->staff)->post(route('internal-tasks.transition', [$task, 'start']))->assertRedirect();
    $this->post(route('internal-tasks.transition', [$task, 'submit']))->assertSessionHasErrors('file');
    $this->post(route('internal-tasks.transition', [$task, 'upload']), ['file' => v2TaskPdf()])->assertRedirect();
    $first = $task->files()->where('kind', 'DRAFT')->sole();
    $firstBytes = Storage::disk('submissions')->get($first->file_path);
    $this->post(route('internal-tasks.transition', [$task, 'submit']))->assertRedirect();
    $this->post(route('internal-tasks.transition', [$task, 'approve']))->assertForbidden();
    $this->actingAs($this->head)->post(route('internal-tasks.transition', [$task, 'revision']))->assertSessionHasErrors('notes');
    $this->post(route('internal-tasks.transition', [$task, 'revision']), ['notes' => 'Perbaiki nomor surat privat'])->assertRedirect();
    $this->actingAs($this->staff)->post(route('internal-tasks.transition', [$task, 'submit']))->assertSessionHasErrors('file');
    $this->post(route('internal-tasks.transition', [$task, 'upload']), ['file' => v2TaskPdf('revision.pdf')])->assertRedirect();
    $second = $task->files()->where('kind', 'DRAFT')->where('is_current', true)->sole();
    $this->post(route('internal-tasks.transition', [$task, 'submit']))->assertRedirect();
    $this->actingAs($this->head)->get(route('internal-tasks.show', $task))->assertOk()->assertSee('Setujui dokumen');
    $this->post(route('internal-tasks.transition', [$task, 'approve']), ['notes' => 'Versi final disetujui'])->assertRedirect();
    $task->refresh();
    expect($task->status)->toBe(InternalTaskStatus::APPROVED)->and($task->approved_file_id)->toBe($second->id)->and($task->delivered_at)->toBeNull()->and(OutgoingDocumentEntry::count())->toBe(0);
    $this->actingAs($this->staff)->post(route('internal-tasks.transition', [$task, 'complete']))->assertForbidden();
    $this->post(route('internal-tasks.transition', [$task, 'upload']), ['file' => v2TaskPdf()])->assertForbidden();
    $this->post(route('internal-tasks.transition', [$task, 'deliver']), ['delivered_at' => '2026-10-09T11:00:00'])->assertSessionHasErrors('delivered_at');
    $this->travel(1)->minutes();
    $this->post(route('internal-tasks.transition', [$task, 'deliver']), ['delivered_at' => now('Asia/Jakarta')->format('Y-m-d\TH:i:s'), 'notes' => 'Diterima di kantor ADUM', 'file' => v2TaskPdf('proof.pdf')])->assertRedirect()->assertSessionHasNoErrors();
    expect($task->fresh()->status)->toBe(InternalTaskStatus::DELIVERED)->and($task->fresh()->delivered_at->format('H:i:s'))->toBe('03:01:00')->and(OutgoingDocumentEntry::count())->toBe(0);
    $this->post(route('internal-tasks.transition', [$task, 'complete']))->assertRedirect()->assertSessionHasNoErrors();
    $entry = OutgoingDocumentEntry::sole();
    expect($task->fresh()->status)->toBe(InternalTaskStatus::COMPLETED)->and($entry->approved_file_id)->toBe($second->id)->and($entry->internal_task_id)->toBe($task->id)
        ->and(InternalTaskFileVersion::count())->toBe(4)->and(Storage::disk('submissions')->allFiles())->toHaveCount(4)->and(Storage::disk('submissions')->get($first->file_path))->toBe($firstBytes);
    $this->get(route('administrative-archive.index', ['kind' => 'SURAT_KELUAR']))->assertOk()->assertSee($task->title)->assertSee('ADUM');
    $this->get(route('internal-tasks.files.download', $first))->assertOk()->assertDownload('draft.pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($this->staff->notifications()->count())->toBe(3)->and($this->head->notifications()->count())->toBe(4)->and($this->otherStaff->notifications()->count())->toBe(0);
    $this->actingAs($this->otherStaff)->get(route('administrative-archive.index', ['kind' => 'SURAT_KELUAR']))->assertOk()->assertDontSee($task->title);
    $audit = AuditLog::where('event', 'like', 'INTERNAL_TASK_%')->get()->toJson();
    expect($audit)->not->toContain($task->title)->not->toContain($task->instructions)->not->toContain('Perbaiki nomor surat privat')->not->toContain($first->file_path);
    expect(fn () => $entry->delete())->toThrow(LogicException::class);
    $this->get('/storage/'.$first->file_path)->assertForbidden();
});

test('stale transitions and forbidden recipients cannot alter approval or delivery records', function () {
    $task = app(CreateInternalTaskAction::class)->execute($this->head, v2TaskData($this->staff));
    v2ReviewTask($task, $this->staff);
    $action = app(TransitionInternalTaskAction::class);
    $action->execute($task, $this->head, 'approve');
    $before = $task->fresh()->getAttributes();
    expect(fn () => $action->execute($task, $this->head, 'approve'))->toThrow(AuthorizationException::class);
    expect(fn () => $action->execute($task, $this->otherStaff, 'deliver', ['delivered_at' => now('Asia/Jakarta')->format('Y-m-d\TH:i:s')]))->toThrow(AuthorizationException::class);
    expect($task->fresh()->getAttributes())->toBe($before);
    $this->staff->update(['is_active' => false]);
    expect(fn () => $action->execute($task, $this->staff, 'deliver', ['delivered_at' => now('Asia/Jakarta')->format('Y-m-d\TH:i:s')]))->toThrow(AuthorizationException::class);
});

test('single current and ownership constraints hold for retained task files', function () {
    $task = app(CreateInternalTaskAction::class)->execute($this->head, v2TaskData($this->staff));
    v2ReviewTask($task, $this->staff);
    app(TransitionInternalTaskAction::class)->execute($task, $this->head, 'revision', ['notes' => 'Revisi']);
    app(TransitionInternalTaskAction::class)->execute($task, $this->staff, 'upload', ['file' => v2TaskPdf()]);
    $first = $task->files()->where('kind', 'DRAFT')->where('version', 1)->sole();
    expect(fn () => DB::transaction(fn () => DB::table('internal_task_file_versions')->where('id', $first->id)->update(['is_current' => true])))->toThrow(QueryException::class);
    $other = app(CreateInternalTaskAction::class)->execute($this->head, v2TaskData($this->otherStaff));
    expect(fn () => DB::transaction(fn () => DB::table('internal_tasks')->where('id', $other->id)->update(['approved_file_id' => $first->id])))->toThrow(QueryException::class);
});

test('invalid PDFs fail without versions and audited-write failures roll back new bytes and state', function () {
    $task = app(CreateInternalTaskAction::class)->execute($this->head, v2TaskData($this->staff));
    $action = app(TransitionInternalTaskAction::class);
    $action->execute($task, $this->staff, 'start');
    expect(fn () => $action->execute($task, $this->staff, 'upload', ['file' => UploadedFile::fake()->createWithContent('renamed.pdf', 'script content')]))->toThrow(ValidationException::class);
    $action->execute($task, $this->staff, 'upload', ['file' => v2TaskPdf()]);
    $retained = $task->files()->sole();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->once()->andThrow(new RuntimeException('Fixture audit unavailable'));
    expect(fn () => $action->execute($task, $this->staff, 'upload', ['file' => v2TaskPdf()]))->toThrow(RuntimeException::class);
    expect($task->files()->count())->toBe(1)->and(Storage::disk('submissions')->allFiles())->toBe([$retained->file_path])->and($retained->fresh()->is_current)->toBeTrue()->and($task->fresh()->status)->toBe(InternalTaskStatus::IN_PROGRESS);
});

test('approved file byte tampering prevents download and physical delivery', function () {
    $task = app(CreateInternalTaskAction::class)->execute($this->head, v2TaskData($this->staff));
    v2ReviewTask($task, $this->staff);
    app(TransitionInternalTaskAction::class)->execute($task, $this->head, 'approve');
    $file = $task->fresh()->approvedFile;
    Storage::disk('submissions')->put($file->file_path, 'changed bytes');
    $this->actingAs($this->staff)->get(route('internal-tasks.files.download', $file))->assertNotFound();
    $this->post(route('internal-tasks.transition', [$task, 'deliver']), ['delivered_at' => now('Asia/Jakarta')->format('Y-m-d\TH:i:s')])->assertSessionHasErrors('file');
    expect($task->fresh()->status)->toBe(InternalTaskStatus::APPROVED)->and($task->fresh()->delivered_at)->toBeNull();
});

test('retained task versions are authoritative backup references while missing bytes fail verification', function () {
    $task = app(CreateInternalTaskAction::class)->execute($this->head, v2TaskData($this->staff) + ['file' => v2TaskPdf()]);
    $file = $task->files()->sole();
    $aliases = array_map(fn ($source) => $source[0], BackupFileReferences::SOURCES);
    $domains = ['private' => ['root' => Storage::disk('submissions')->path(''), 'disks' => array_values(array_unique($aliases))]];
    $references = app(BackupFileReferences::class);
    $audit = $references->audit(DB::connection(), $domains, ['private' => [$file->file_path => ['size' => $file->file_size, 'sha256' => $file->sha256]]]);
    expect($audit['private']['referenced'])->toBe(1)->and($audit['private']['missing'])->toBe(0);
    $missing = $references->audit(DB::connection(), $domains, ['private' => []]);
    expect(fn () => $references->assertComplete($missing))->toThrow(BackupFailure::class);
});

test('task PDF boundaries reject executable office and oversized uploads without storing instruction files', function (string $kind) {
    $file = match ($kind) {
        'executable' => UploadedFile::fake()->createWithContent('bad.php', '<?php echo 1;'),
        'office' => UploadedFile::fake()->createWithContent('file.docx', 'PK office'),
        default => UploadedFile::fake()->create('large.pdf', 20481, 'application/pdf'),
    };
    $this->actingAs($this->head)->post(route('internal-tasks.store'), v2TaskData($this->staff) + ['file' => $file])->assertSessionHasErrors('file');
    expect(InternalTask::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toBe([]);
})->with(['executable', 'office', 'oversized']);
