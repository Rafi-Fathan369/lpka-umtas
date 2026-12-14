<?php

use App\Actions\Agendas\SaveAgendaAction;
use App\Actions\Reporting\SaveReportArchiveAction;
use App\Models\Agenda;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\ReportArchive;
use App\Models\ReportType;
use App\Models\User;
use Database\Seeders\RevisionV2PermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

function v2HeadPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('report.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
}

function v2AgendaPayload(?int $division): array
{
    return ['title' => 'Agenda dalam kewenangan', 'category' => 'KEGIATAN', 'start_date' => '2026-10-09', 'start_time' => '09:00', 'visibility' => 'INTERNAL', 'is_active' => true, 'division_id' => $division];
}

beforeEach(function () {
    Storage::fake('agenda_attachments');
    Storage::fake('report_archives');
    $this->division = Division::factory()->create();
    $this->other = Division::factory()->create();
});

test('deployment permission seeder grants only approved report capability without restoring revoked grants', function () {
    $role = Role::findByName('kepala_lpka');
    $role->revokePermissionTo(['upload-report-archive', 'view-system-report']);
    $this->seed(RevisionV2PermissionSeeder::class);
    $this->seed(RevisionV2PermissionSeeder::class);
    expect($role->fresh()->hasPermissionTo('upload-report-archive'))->toBeTrue()->and($role->fresh()->hasPermissionTo('view-system-report'))->toBeFalse();
    expect(AuditLog::where('event', 'ROLE_PERMISSION_GRANTED')->count())->toBe(1);
});

test('division head manages own agenda and private versions but cannot change division or publish', function () {
    $actor = User::factory()->create(['division_id' => $this->division->id])->assignRole('kepala_bagian');
    $this->actingAs($actor)->get(route('agendas.create'))->assertOk()->assertSee($this->division->name)->assertDontSee($this->other->name);
    $this->post(route('agendas.store'), v2AgendaPayload($this->division->id) + ['file' => v2HeadPdf()])->assertSessionHasNoErrors();
    $agenda = Agenda::sole();
    $this->get(route('agendas.show', $agenda))->assertOk();
    $this->post(route('agendas.files.store', $agenda), ['file' => v2HeadPdf()])->assertSessionHasNoErrors();
    expect($agenda->fileVersions()->count())->toBe(2)->and($agenda->fresh()->attachment_is_public)->toBeFalse();
    $this->put(route('agendas.update', $agenda), v2AgendaPayload($this->other->id))->assertForbidden();
    $this->put(route('agendas.update', $agenda), array_replace(v2AgendaPayload($this->division->id), ['visibility' => 'PUBLIC']))->assertForbidden();
    $this->put(route('agendas.attachment.publish', $agenda), ['current_file_id' => $agenda->currentFile->id, 'attachment_is_public' => true])->assertForbidden();
    expect(fn () => app(SaveAgendaAction::class)->execute(null, $actor, v2AgendaPayload(null)))->toThrow(AuthorizationException::class);
    $this->get(route('public.agenda', $agenda))->assertNotFound();
});

test('institution head manages institutional agenda but cannot edit division agenda or publish', function () {
    $actor = User::factory()->create()->assignRole('kepala_lpka');
    $this->actingAs($actor)->post(route('agendas.store'), v2AgendaPayload(null))->assertSessionHasNoErrors();
    $institution = Agenda::sole();
    $this->put(route('agendas.update', $institution), array_replace(v2AgendaPayload(null), ['title' => 'Perubahan institusi']))->assertSessionHasNoErrors();
    $this->post(route('agendas.store'), v2AgendaPayload($this->division->id))->assertForbidden();
    $foreign = Agenda::factory()->create(['division_id' => $this->division->id, 'is_active' => true, 'visibility' => 'INTERNAL']);
    $this->get(route('agendas.show', $foreign))->assertOk();
    $this->put(route('agendas.update', $foreign), v2AgendaPayload(null))->assertForbidden();
});

test('head report uploads reuse private archive versions and enforce scope in direct actions', function (string $role) {
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? $this->division->id : null])->assignRole($role);
    $scope = $role === 'kepala_bagian' ? $this->division->id : null;
    $type = ReportType::create(['code' => 'V2', 'name' => 'Laporan V2', 'is_active' => true]);
    $data = ['report_type_id' => $type->id, 'division_id' => $scope, 'title' => 'Laporan privat kepala', 'year' => 2026, 'period' => 'Oktober', 'reporting_period_type' => 'MONTHLY', 'is_active' => true, 'file' => v2HeadPdf()];
    $this->actingAs($actor)->get(route('report-archives.create'))->assertOk()->assertDontSee($this->other->name);
    $this->post(route('report-archives.store'), $data)->assertSessionHasNoErrors();
    $archive = ReportArchive::sole();
    expect($archive->division_id)->toBe($scope)->and($archive->uploaded_by)->toBe($actor->id);
    $first = $archive->files()->sole();
    $this->get(route('report-archives.download', $first))->assertOk()->assertDownload('report.pdf');
    $this->post(route('report-archives.replace', $archive), ['file' => v2HeadPdf()])->assertSessionHasNoErrors();
    expect($archive->files()->count())->toBe(2)->and(Storage::disk('report_archives')->exists($first->file_path))->toBeTrue();
    $this->put(route('report-archives.update', $archive), array_replace($data, ['division_id' => $this->other->id]))->assertForbidden();
    expect(fn () => app(SaveReportArchiveAction::class)->execute(null, $actor, array_replace($data, ['division_id' => $this->other->id])))->toThrow(AuthorizationException::class);
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->get(route('report-archives.download', $first))->assertForbidden();
})->with(['kepala_bagian', 'kepala_lpka']);
