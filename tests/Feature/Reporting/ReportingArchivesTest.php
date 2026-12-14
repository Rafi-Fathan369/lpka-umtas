<?php

use App\Actions\Reporting\SaveReportArchiveAction;
use App\Actions\Users\AssignUserRoleAction;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Questionnaire;
use App\Models\ReportArchive;
use App\Models\ReportArchiveFileVersion;
use App\Models\ReportType;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\SubmissionApproval;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Reporting\ArchiveQuery;
use App\Services\Reporting\ReportStatisticsQuery;
use Database\Seeders\ReportTypeSeeder;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

function reportActor(string $role = 'super_admin', ?Division $division = null): User
{
    return User::factory()->create(['division_id' => $division?->id])->assignRole($role);
}

function reportPayload(?Division $division = null, array $overrides = []): array
{
    return $overrides + ['title' => 'Laporan operasional', 'report_type_id' => ReportType::firstOrFail()->id, 'division_id' => $division?->id,
        'year' => 2026, 'reporting_period_type' => 'ANNUAL', 'period' => 'Tahun akademik 2026', 'period_start' => '2026-01-01', 'period_end' => '2026-12-31',
        'document_number' => 'LPKA/2026/001', 'document_date' => '2026-10-07', 'is_active' => true,
        'file' => UploadedFile::fake()->createWithContent('laporan.pdf', "%PDF-1.7\n1 0 obj\n<<>>\nendobj\n%%EOF")];
}

function reportArchive(?Division $division = null, array $overrides = []): ReportArchive
{
    return app(SaveReportArchiveAction::class)->execute(null, reportActor(), reportPayload($division, $overrides));
}

function reportSubmission(ServiceType $service, string $status = 'SUBMITTED', string $date = '2026-04-10 12:00:00', array $extra = []): Submission
{
    return Submission::factory()->create($extra + ['service_type_id' => $service->id, 'division_id' => $service->division_id, 'status' => $status,
        'submitted_at' => $status === 'DRAFT' ? null : $date]);
}

function reportPeriod(array $filters = []): array
{
    return $filters + ['date_from' => '2026-01-01', 'date_to' => '2026-12-31'];
}

beforeEach(function () {
    Storage::fake('report_archives');
    Storage::fake('public_downloads');
    $this->seed(ReportTypeSeeder::class);
});

test('Super Admin uploads a private archive with metadata and server ownership', function () {
    $admin = reportActor();
    $division = Division::factory()->create();
    $this->actingAs($admin)->get(route('report-archives.create'))->assertOk()->assertSee('Unggah laporan');
    $this->post(route('report-archives.store'), reportPayload($division))->assertSessionHasNoErrors();
    $archive = ReportArchive::firstOrFail();
    $file = $archive->files()->firstOrFail();
    expect($archive->uploaded_by)->toBe($admin->id)->and($archive->division_id)->toBe($division->id)
        ->and($file->uploaded_by)->toBe($admin->id)->and($file->version)->toBe(1)->and($file->is_current)->toBeTrue()
        ->and($file->mime_type)->toBe('application/pdf')->and($file->original_name)->toBe('laporan.pdf');
    expect($file->file_path)->toMatch('/^archives\/\d+\/[a-f0-9]{40}\.pdf$/');
    Storage::disk('report_archives')->assertExists($file->file_path);
    Storage::disk('public_downloads')->assertMissing($file->file_path);
    $this->get(route('report-archives.show', $archive))->assertOk()->assertSee('Riwayat versi')->assertDontSee($file->file_path)->assertDontSee($file->stored_name);
    $this->get(route('report-archives.edit', $archive))->assertOk();
    expect(AuditLog::where('event', 'REPORT_ARCHIVE_CREATED')->count())->toBe(1)->and(AuditLog::where('event', 'REPORT_FILE_UPLOADED')->count())->toBe(1);
});

test('archives reject unsafe or mismatched file types', function (string $name, string $content) {
    $this->actingAs(reportActor())->post(route('report-archives.store'), reportPayload(overrides: ['file' => UploadedFile::fake()->createWithContent($name, $content)]))->assertSessionHasErrors('file');
    expect(ReportArchive::count())->toBe(0)->and(ReportArchiveFileVersion::count())->toBe(0)->and(Storage::disk('report_archives')->allFiles())->toBe([]);
})->with(['script' => ['laporan.php', '<?php echo "unsafe";'], 'fake pdf' => ['laporan.pdf', 'plain text'], 'wrong extension' => ['laporan.docx', '%PDF-1.7'], 'fake office' => ['laporan.xlsx', 'not a ZIP archive']]);

test('office report containers must contain the right markers and have no macros', function (string $extension, bool $macro, bool $correct) {
    $path = tempnam(sys_get_temp_dir(), 'report-office-');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<Types/>');
    $prefix = $extension === 'docx' ? 'word' : 'xl';
    $zip->addFromString($correct ? ($extension === 'docx' ? 'word/document.xml' : 'xl/workbook.xml') : 'other.xml', '<document/>');
    if ($macro) {
        $zip->addFromString($prefix.'/vbaProject.bin', 'macro');
    }
    $zip->close();
    try {
        $response = $this->actingAs(reportActor())->post(route('report-archives.store'), reportPayload(overrides: ['file' => new UploadedFile($path, 'laporan.'.$extension, test: true)]));
        if ($correct && ! $macro) {
            $response->assertSessionHasNoErrors();
            expect(ReportArchiveFileVersion::count())->toBe(1);
        } else {
            $response->assertSessionHasErrors('file');
            expect(ReportArchiveFileVersion::count())->toBe(0);
        }
    } finally {
        if (file_exists($path)) {
            unlink($path);
        }
    }
})->with([['docx', false, true], ['xlsx', false, true], ['docx', true, true], ['xlsx', false, false]]);

test('oversized files ownership overrides and invalid metadata are rejected', function () {
    $this->actingAs(reportActor());
    $this->post(route('report-archives.store'), reportPayload(overrides: ['file' => UploadedFile::fake()->create('big.pdf', 20481)]))->assertSessionHasErrors('file');
    $this->post(route('report-archives.store'), reportPayload(overrides: ['uploaded_by' => 1, 'file_path' => '../secret', 'version' => 10]))->assertSessionHasErrors(['uploaded_by', 'file_path', 'version']);
    $this->post(route('report-archives.store'), reportPayload(overrides: ['period_end' => '2025-01-01', 'year' => 1]))->assertSessionHasErrors(['period_end', 'year']);
    expect(ReportArchive::count())->toBe(0);
});

test('public and mahasiswa cannot access internal archive reporting exports types or audit', function (bool $student) {
    $archive = reportArchive();
    $file = $archive->files()->first();
    if ($student) {
        $this->actingAs(reportActor('mahasiswa')->givePermissionTo(['view-all-report-archive', 'view-system-report', 'manage-settings', 'upload-report-archive']));
    }
    foreach ([route('report-archives.index'), route('report-archives.show', $archive), route('report-archives.download', $file), route('reports.index'), route('reports.export'), route('report-types.index'), route('audit.index')] as $url) {
        $response = $this->get($url);
        $student ? $response->assertForbidden() : $response->assertRedirect(route('login'));
    }
    $response = $this->post(route('report-archives.store'), reportPayload());
    $student ? $response->assertForbidden() : $response->assertRedirect(route('login'));
})->with([false, true]);

test('division heads manage own archives and cannot bypass foreign filters routes or downloads', function () {
    $ownDivision = Division::factory()->create();
    $otherDivision = Division::factory()->create();
    $own = reportArchive($ownDivision, ['title' => 'Arsip sendiri']);
    $other = reportArchive($otherDivision, ['title' => 'Arsip bagian lain']);
    $central = reportArchive(null, ['title' => 'Arsip pusat lembaga']);
    $head = reportActor('kepala_bagian', $ownDivision);
    $response = $this->actingAs($head)->get(route('report-archives.index'))->assertOk()->assertSee('Arsip sendiri')->assertDontSee('Arsip bagian lain')->assertDontSee('Arsip pusat lembaga');
    expect($response->viewData('archives')->total())->toBe(1);
    $this->get(route('report-archives.show', $own))->assertOk()->assertSee('Unggah versi baru');
    foreach ([$other, $central] as $foreign) {
        $this->get(route('report-archives.show', $foreign))->assertForbidden();
        $this->get(route('report-archives.download', $foreign->files()->first()))->assertForbidden();
    }
    $this->get(route('report-archives.index', ['division_id' => $otherDivision->id]))->assertSessionHasErrors('division_id');
    $this->post(route('report-archives.store'), reportPayload($ownDivision))->assertSessionHasNoErrors();
    $this->post(route('report-archives.replace', $own), ['file' => reportPayload()['file']])->assertSessionHasNoErrors();
    $this->post(route('report-archives.store'), reportPayload($otherDivision))->assertForbidden();
    $this->post(route('report-archives.replace', $other), ['file' => reportPayload()['file']])->assertForbidden();
    expect(app(ArchiveQuery::class)->visibleTo($head)->where('division_id', $otherDivision->id)->count())->toBe(0);
});

test('institution roles read all archives and Kepala LPKA manages institution scope only', function (string $role) {
    $one = reportArchive(Division::factory()->create());
    $two = reportArchive(null);
    $this->actingAs(reportActor($role));
    $response = $this->get(route('report-archives.index'))->assertOk();
    expect($response->viewData('archives')->total())->toBe(2);
    $this->get(route('report-archives.show', $one))->assertOk();
    $this->get(route('report-archives.show', $two))->assertOk();
    $download = $this->get(route('report-archives.download', $one->files()->first()))->assertOk()->assertDownload('laporan.pdf')->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($download->streamedContent())->toStartWith('%PDF-');
    if ($role === 'kepala_lpka') {
        $this->get(route('report-archives.edit', $one))->assertForbidden();
        $this->get(route('report-archives.edit', $two))->assertOk();
        $this->get(route('report-types.index'))->assertForbidden();
        $this->get(route('audit.index'))->assertForbidden();
    }
})->with(['super_admin', 'kepala_lpka']);

test('replacements preserve old bytes and exactly one current version including stale models', function () {
    $archive = reportArchive();
    $old = $archive->files()->firstOrFail();
    $oldBytes = Storage::disk('report_archives')->get($old->file_path);
    $admin = reportActor();
    $this->actingAs($admin)->post(route('report-archives.replace', $archive), ['file' => UploadedFile::fake()->createWithContent('v2.pdf', '%PDF-1.7 replacement')])->assertSessionHasNoErrors();
    app(SaveReportArchiveAction::class)->execute($archive, $admin, ['file' => UploadedFile::fake()->createWithContent('v3.pdf', '%PDF-1.7 third')]);
    expect($archive->files()->count())->toBe(3)->and($archive->files()->where('is_current', true)->first()->version)->toBe(3)
        ->and(Storage::disk('report_archives')->get($old->file_path))->toBe($oldBytes)->and($old->fresh()->is_current)->toBeFalse();
    $this->get(route('report-archives.download', $old))->assertOk();
    expect(AuditLog::where('event', 'REPORT_FILE_REPLACED')->count())->toBe(2);
    expect(fn () => $old->delete())->toThrow(LogicException::class);
    expect(fn () => DB::transaction(fn () => DB::table('report_archive_file_versions')->where('id', $old->id)->update(['is_current' => true])))->toThrow(QueryException::class);
});

test('failed replacement rolls back version markers audit rows and newly written file', function () {
    $archive = reportArchive();
    $old = $archive->files()->firstOrFail();
    $admin = reportActor();
    $auditCount = AuditLog::count();
    Event::listen('eloquent.creating: '.ReportArchiveFileVersion::class, fn () => throw new RuntimeException('Simulated failure'));
    try {
        expect(fn () => app(SaveReportArchiveAction::class)->execute($archive, $admin, ['file' => UploadedFile::fake()->createWithContent('new.pdf', '%PDF-1.7 new')]))->toThrow(RuntimeException::class);
    } finally {
        Event::forget('eloquent.creating: '.ReportArchiveFileVersion::class);
    }
    expect($old->fresh()->is_current)->toBeTrue()->and($archive->files()->count())->toBe(1)
        ->and(Storage::disk('report_archives')->allFiles())->toBe([$old->file_path])->and(AuditLog::count())->toBe($auditCount);
});

test('archive filters pagination metadata updates and deactivation retain files', function () {
    $division = Division::factory()->create();
    $archive = reportArchive($division, ['title' => 'Evaluasi khusus']);
    reportArchive($division, ['title' => 'Arsip tahun lain', 'year' => 2025]);
    $this->actingAs(reportActor())->get(route('report-archives.index', ['q' => 'khusus', 'year' => 2026, 'reporting_period_type' => 'ANNUAL']))->assertOk()->assertSee('Evaluasi khusus')->assertDontSee('Arsip tahun lain');
    $payload = reportPayload($division, ['title' => 'Judul diperbarui', 'is_active' => false]);
    unset($payload['file']);
    $this->put(route('report-archives.update', $archive), $payload)->assertSessionHasNoErrors();
    expect($archive->fresh()->is_active)->toBeFalse()->and($archive->files()->count())->toBe(1);
    $this->get(route('report-archives.show', $archive))->assertOk()->assertSee('Judul diperbarui');
    expect(Gate::allows('delete', $archive))->toBeFalse();
});

test('archive files cannot be accessed through public domains or arbitrary persisted paths', function () {
    $archive = reportArchive(null, ['title' => 'Dokumen internal rahasia']);
    $file = $archive->files()->first();
    $this->get('/storage/'.$file->file_path)->assertForbidden();
    $this->get(route('public.downloads'))->assertOk()->assertDontSee('Dokumen internal rahasia');
    $this->get(route('home'))->assertOk()->assertDontSee('Arsip laporan internal');
    DB::table('report_archive_file_versions')->where('id', $file->id)->update(['file_path' => '../submissions/secret.pdf']);
    $this->actingAs(reportActor())->get(route('report-archives.download', $file))->assertNotFound();
    expect(config('filesystems.disks.report_archives.serve'))->toBeFalse();
});

test('report type master is maintainable deactivatable and repeatably seeded', function () {
    $admin = reportActor();
    $this->actingAs($admin)->get(route('report-types.index'))->assertOk();
    $this->post(route('report-types.store'), ['code' => 'LOCAL', 'name' => 'Laporan khusus', 'is_active' => true])->assertSessionHasNoErrors();
    $type = ReportType::where('code', 'LOCAL')->firstOrFail();
    $this->put(route('report-types.update', $type), ['code' => 'LOCAL', 'name' => 'Jenis nonaktif', 'is_active' => false])->assertSessionHasNoErrors();
    $this->post(route('report-archives.store'), reportPayload(overrides: ['report_type_id' => $type->id]))->assertSessionHasErrors('report_type_id');
    $seeded = ReportType::where('code', 'ANNUAL')->firstOrFail();
    $seeded->update(['name' => 'Nama resmi diubah', 'is_active' => false]);
    $this->seed(ReportTypeSeeder::class);
    expect($seeded->fresh()->name)->toBe('Nama resmi diubah')->and($seeded->fresh()->is_active)->toBeFalse()->and(ReportType::count())->toBe(11);
    expect(AuditLog::where('event', 'REPORT_TYPE_SAVED')->count())->toBe(2);
});

test('reporting aggregates status service division month and decisions with date semantics', function (string $role) {
    $actor = reportActor($role);
    $service = ServiceType::factory()->create(['name' => 'Layanan biasa']);
    $second = ServiceType::factory()->create();
    $completed = reportSubmission($service, 'COMPLETED');
    reportSubmission($service, 'REJECTED', '2026-05-02 09:00:00');
    reportSubmission($second, 'REVISION_REQUIRED');
    reportSubmission($service, 'DRAFT');
    reportSubmission($service, 'SUBMITTED', '2025-12-01 10:00:00');
    $step = $service->workflowSteps()->create(['step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Verifikasi', 'is_required' => true]);
    SubmissionApproval::factory()->create(['submission_id' => $completed->id, 'workflow_step_id' => $step->id, 'decision' => 'approved', 'decided_at' => '2026-05-03']);
    $response = $this->actingAs($actor)->get(route('reports.index', reportPeriod()))->assertOk();
    expect($response->viewData('total'))->toBe(3)->and((int) $response->viewData('statuses')['COMPLETED'])->toBe(1)
        ->and($response->viewData('serviceCounts')->sum('total'))->toBe(3)->and($response->viewData('divisionCounts')->sum('total'))->toBe(3)
        ->and((int) $response->viewData('decisions')['approved'])->toBe(1)->and($response->viewData('months')->pluck('total', 'month')->map(fn ($n) => (int) $n)->all())->toBe(['2026-04' => 2, '2026-05' => 1]);
    $this->get(route('reports.index', reportPeriod(['status' => 'COMPLETED', 'service_type_id' => $service->id])))->assertOk()->assertViewHas('total', 1);
})->with(['super_admin', 'kepala_lpka']);

test('division reports and exports ignore other divisions and reject filter bypasses', function () {
    $own = ServiceType::factory()->create(['name' => 'Layanan sendiri']);
    $foreign = ServiceType::factory()->create(['name' => 'Layanan asing']);
    reportSubmission($own, 'COMPLETED');
    reportSubmission($foreign, 'REJECTED');
    $head = reportActor('kepala_bagian', $own->division);
    $this->actingAs($head)->get(route('reports.index', reportPeriod()))->assertOk()->assertViewHas('total', 1)->assertSee('Layanan sendiri')->assertDontSee('Layanan asing');
    foreach (['reports.index', 'reports.export'] as $name) {
        $this->get(route($name, reportPeriod(['division_id' => $foreign->division_id])))->assertSessionHasErrors('division_id');
        $this->get(route($name, reportPeriod(['service_type_id' => $foreign->id])))->assertSessionHasErrors('service_type_id');
    }
    $csv = $this->get(route('reports.export', reportPeriod()))->assertOk()->streamedContent();
    expect($csv)->toContain('Layanan sendiri')->not->toContain('Layanan asing');
    expect(app(ReportStatisticsQuery::class)->submissions($head, ['division_id' => $foreign->division_id])->count())->toBe(0);
});

test('confidential flags contribute only anonymous totals and never service names or detail payloads', function (string $role) {
    $service = ServiceType::factory()->create(['name' => 'Nama layanan rahasia', 'is_confidential' => true]);
    $normal = ServiceType::factory()->create(['name' => 'Layanan dengan snapshot rahasia']);
    $secret = reportSubmission($service, extra: ['title' => 'Judul sangat rahasia', 'guest_email' => 'private@example.test', 'guest_name' => 'Pemohon rahasia']);
    reportSubmission($normal, extra: ['is_confidential' => true]);
    $secret->comments()->create(['visibility' => 'INTERNAL', 'body' => 'Catatan sangat rahasia']);
    $this->actingAs(reportActor($role))->get(route('reports.index', reportPeriod()))->assertOk()->assertViewHas('total', 2)
        ->assertDontSee('Nama layanan rahasia')->assertDontSee('Layanan dengan snapshot rahasia')->assertDontSee('Judul sangat rahasia')->assertDontSee('private@example.test')->assertDontSee('Catatan sangat rahasia')->assertDontSee($secret->tracking_code);
    $csv = $this->get(route('reports.export', reportPeriod()))->assertOk()->streamedContent();
    expect($csv)->toContain('SUBMITTED')->not->toContain('Nama layanan rahasia')->not->toContain('Judul sangat rahasia')->not->toContain('private@example.test');
    $this->get(route('reports.export', reportPeriod(['service_type_id' => $service->id])))->assertSessionHasErrors('service_type_id');
})->with(['super_admin', 'kepala_lpka']);

test('CSV uses UI filters preserves full aggregate results and neutralizes spreadsheet formulas', function () {
    $service = ServiceType::factory()->create(['name' => '=HYPERLINK("bad")']);
    reportSubmission($service, 'COMPLETED');
    reportSubmission($service, 'REJECTED');
    reportSubmission($service, 'COMPLETED', '2025-03-10');
    $filters = reportPeriod(['status' => 'COMPLETED']);
    $this->actingAs(reportActor())->get(route('reports.index', $filters))->assertOk()->assertViewHas('total', 1);
    $response = $this->get(route('reports.export', $filters))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $csv = $response->streamedContent();
    expect($csv)->toContain("'=HYPERLINK")->toContain('COMPLETED,1')->not->toContain('REJECTED');
    expect(AuditLog::where('event', 'SYSTEM_REPORT_EXPORTED')->count())->toBe(1);
});

test('service filtered totals decisions and CSV cannot reveal confidential snapshots in an ordinary service', function () {
    $service = ServiceType::factory()->create(['is_confidential' => false]);
    $ordinary = reportSubmission($service, 'COMPLETED', extra: ['is_confidential' => false]);
    $private = reportSubmission($service, 'COMPLETED', extra: ['is_confidential' => true, 'title' => 'Private snapshot title']);
    $step = $service->workflowSteps()->create(['step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Verifikasi', 'is_required' => true]);
    foreach ([$ordinary, $private] as $submission) {
        SubmissionApproval::factory()->create(['submission_id' => $submission->id, 'workflow_step_id' => $step->id, 'decision' => 'approved', 'decided_at' => '2026-04-11']);
    }
    $this->actingAs(reportActor());
    $broad = $this->get(route('reports.index', reportPeriod()))->assertOk();
    expect($broad->viewData('total'))->toBe(2)->and((int) $broad->viewData('decisions')['approved'])->toBe(2);
    $filters = reportPeriod(['service_type_id' => $service->id]);
    $filtered = $this->get(route('reports.index', $filters))->assertOk()->assertDontSee('Private snapshot title');
    expect($filtered->viewData('total'))->toBe(1)->and((int) $filtered->viewData('decisions')['approved'])->toBe(1)
        ->and((int) $filtered->viewData('serviceCounts')->first()->total)->toBe(1);
    $csv = $this->get(route('reports.export', $filters))->assertOk()->streamedContent();
    expect($csv)->toContain('Semua,1')->toContain('approved,1')->not->toContain('Private snapshot title');
});

test('report filters validate malformed dates ranges and unsupported statuses without server errors', function () {
    $this->actingAs(reportActor());
    $this->get(route('reports.index', ['date_from' => 'invalid', 'date_to' => '2026-10-07']))->assertSessionHasErrors('date_from');
    $this->get(route('reports.index', ['date_from' => '2000-01-01', 'date_to' => '2026-01-01']))->assertSessionHasErrors('date_to');
    $this->get(route('reports.export', reportPeriod(['status' => 'ADMIN_APPROVED'])))->assertSessionHasErrors('status');
});

test('questionnaire reporting counts responses only for separately authorized institution managers', function () {
    $survey = Questionnaire::create(['title' => 'Survei internal', 'slug' => 'survei-internal', 'access_type' => 'AUTHENTICATED', 'is_active' => true]);
    $response = $survey->responses()->make(['respondent_name' => 'Responden rahasia', 'respondent_email' => 'private-survey@example.test']);
    $response->setAttribute('submitted_at', '2026-04-10');
    $response->save();
    $admin = reportActor();
    $this->actingAs($admin)->get(route('reports.index', reportPeriod()))->assertOk()->assertViewHas('questionnaireTotals', ['active' => 1, 'responses' => 1])->assertDontSee('private-survey@example.test')->assertDontSee('Responden rahasia');
    $this->get(route('reports.index', reportPeriod(['division_id' => Division::factory()->create()->id])))->assertViewHas('questionnaireTotals', null);
    $this->actingAs(reportActor('kepala_lpka'))->get(route('reports.index', reportPeriod()))->assertOk()->assertViewHas('questionnaireTotals', null);
});

test('audit metadata uses a strict allowlist and rows are immutable and read only', function () {
    $admin = reportActor();
    $audit = app(AuditRecorder::class)->record('REPORT_ARCHIVE_UPDATED', $admin, metadata: ['is_active' => true, 'version' => 2, 'password' => 'SECRET PASSWORD', 'email' => 'secret@example.test', 'file_path' => 'private/path', 'token' => 'SECRET TOKEN', 'section' => 'javascript:unsafe', 'operation' => 'not-registered']);
    expect($audit->metadata)->toBe(['version' => 2, 'is_active' => true]);
    expect(fn () => $audit->update(['event' => 'LOGIN']))->toThrow(LogicException::class);
    expect(fn () => $audit->delete())->toThrow(LogicException::class);
    // Even a legacy row with unsafe JSON is sanitized again on display.
    DB::table('audit_logs')->where('id', $audit->id)->update(['metadata' => json_encode(['password' => 'INJECTED SECRET', 'version' => 2])]);
    $this->actingAs($admin)->get(route('audit.index'))->assertOk()->assertSee('REPORT_ARCHIVE_UPDATED')->assertDontSee('INJECTED SECRET');
    $this->put('/dashboard/audit/'.$audit->id, ['event' => 'LOGIN'])->assertNotFound();
    $this->delete('/dashboard/audit/'.$audit->id)->assertNotFound();
});

test('audit filters match dates actor event subject and division without exposing mutation routes', function () {
    $division = Division::factory()->create();
    $archive = reportArchive($division);
    $admin = reportActor();
    app(AuditRecorder::class)->record('REPORT_ARCHIVE_UPDATED', $admin, $archive, $division->id);
    $response = $this->actingAs($admin)->get(route('audit.index', ['date_from' => now()->toDateString(), 'date_to' => now()->toDateString(), 'event' => 'REPORT_ARCHIVE_UPDATED', 'actor_user_id' => $admin->id, 'subject_type' => 'ReportArchive', 'division_id' => $division->id]))->assertOk();
    expect($response->viewData('logs')->total())->toBe(1);
});

test('administrative user service public content and questionnaire changes create sanitized audit records', function () {
    $admin = reportActor();
    $user = reportActor('mahasiswa');
    app(AssignUserRoleAction::class)->handle($admin, $user, 'kepala_lpka');
    ServiceType::factory()->create(['description' => 'PRIVATE CONFIG CONTENT']);
    $this->actingAs($admin)->post(route('questionnaires.store'), ['title' => 'Private survey title', 'slug' => 'private-survey', 'access_type' => 'AUTHENTICATED', 'is_active' => false])->assertSessionHasNoErrors();
    $this->post(route('public-content.store', 'categories'), ['name' => 'Kategori resmi', 'slug' => 'kategori-resmi'])->assertSessionHasNoErrors();
    foreach (['USER_CREATED', 'USER_ROLE_CHANGED', 'SERVICE_CONFIGURATION_SAVED', 'QUESTIONNAIRE_SAVED', 'PUBLIC_CONTENT_SAVED'] as $event) {
        expect(AuditLog::where('event', $event)->exists())->toBeTrue();
    }
    expect(AuditLog::all()->toJson())->not->toContain('PRIVATE CONFIG CONTENT')->not->toContain('Private survey title')->not->toContain($admin->email);
});

test('permission revocation inactive accounts and multiple role precedence cannot widen Phase 8 access', function () {
    $division = Division::factory()->create();
    $other = reportArchive(Division::factory()->create());
    $studentAdmin = reportActor('mahasiswa')->assignRole('super_admin');
    $this->actingAs($studentAdmin)->get(route('reports.index'))->assertForbidden();
    $headAdmin = reportActor('kepala_bagian', $division)->assignRole('super_admin');
    $this->actingAs($headAdmin)->get(route('report-archives.show', $other))->assertForbidden();
    $this->get(route('audit.index'))->assertForbidden();
    $admin = reportActor();
    $admin->roles()->first()->revokePermissionTo('view-system-report');
    $this->actingAs($admin)->get(route('reports.export'))->assertForbidden();
    $admin->update(['is_active' => false]);
    expect(Gate::forUser($admin)->allows('viewAny', ReportArchive::class))->toBeFalse();
});

test('Phase 8 navigation is internal and query counts stay bounded as archives grow', function () {
    $division = Division::factory()->create();
    $archive = reportArchive($division);
    $admin = reportActor();
    $this->actingAs($admin)->get(route('report-archives.index'))->assertOk()->assertSee(route('administration.index'), false)->assertSee(route('report-archives.index'), false)->assertSee('Audit');
    $this->actingAs(reportActor('kepala_bagian', $division))->get(route('report-archives.index'))->assertOk()->assertDontSee('href="'.route('audit.index').'"', false);
    $this->actingAs(reportActor('mahasiswa'))->get(route('dashboard'))->assertOk()->assertDontSee('Laporan & Arsip')->assertDontSee('href="'.route('audit.index').'"', false);
    DB::enableQueryLog();
    app(ArchiveQuery::class)->execute($admin, []);
    $small = count(DB::getQueryLog());
    DB::disableQueryLog();
    for ($i = 0; $i < 25; $i++) {
        $copy = $archive->replicate();
        $copy->save();
    }
    DB::flushQueryLog();
    DB::enableQueryLog();
    $result = app(ArchiveQuery::class)->execute($admin, []);
    $large = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($large)->toBeLessThanOrEqual($small + 2)->and($result['archives']->count())->toBe(20)->and($result['archives']->total())->toBe(26);
});

test('revoked archive and audit capabilities deny resource URLs as well as menus', function () {
    $archive = reportArchive();
    $admin = reportActor();
    $admin->roles()->first()->revokePermissionTo(['view-all-report-archive', 'manage-settings']);
    $this->actingAs($admin)->get(route('report-archives.index'))->assertForbidden();
    $this->get(route('report-archives.download', $archive->files()->first()))->assertForbidden();
    $this->get(route('audit.index'))->assertForbidden();
    $this->get(route('report-types.index'))->assertForbidden();
});

test('an archive division reassignment changes access to every retained version and records the change', function () {
    $first = Division::factory()->create();
    $second = Division::factory()->create();
    $archive = reportArchive($first);
    $file = $archive->files()->first();
    $payload = reportPayload($second);
    unset($payload['file']);
    $this->actingAs(reportActor())->put(route('report-archives.update', $archive), $payload)->assertSessionHasNoErrors();
    $this->actingAs(reportActor('kepala_bagian', $first))->get(route('report-archives.download', $file))->assertForbidden();
    $this->actingAs(reportActor('kepala_bagian', $second))->get(route('report-archives.download', $file))->assertOk();
    expect(AuditLog::where('event', 'REPORT_ARCHIVE_UPDATED')->first()->metadata)->toMatchArray(['from_division_id' => $first->id, 'to_division_id' => $second->id]);
});

test('CSV exports all grouped rows beyond the on screen page without exporting submissions', function () {
    $division = Division::factory()->create();
    for ($i = 0; $i < 22; $i++) {
        $service = ServiceType::factory()->create(['division_id' => $division->id, 'name' => 'Layanan '.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        reportSubmission($service, extra: ['title' => 'Judul individu tidak diekspor']);
    }
    $this->actingAs(reportActor());
    $view = $this->get(route('reports.index', reportPeriod()))->assertOk();
    expect($view->viewData('serviceCounts')->count())->toBe(20)->and($view->viewData('serviceCounts')->total())->toBe(22);
    $csv = $this->get(route('reports.export', reportPeriod()))->assertOk()->streamedContent();
    expect($csv)->toContain('Layanan 21')->not->toContain('Judul individu tidak diekspor');
});

test('decision period includes earlier submissions and submission dates use inclusive boundaries', function () {
    $service = ServiceType::factory()->create();
    $old = reportSubmission($service, 'COMPLETED', '2025-01-01');
    reportSubmission($service, 'SUBMITTED', '2026-01-01 00:00:00');
    reportSubmission($service, 'SUBMITTED', '2026-12-31 23:59:59');
    reportSubmission($service, 'SUBMITTED', '2027-01-01 00:00:00');
    $step = $service->workflowSteps()->create(['step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Verifikasi', 'is_required' => true]);
    SubmissionApproval::factory()->create(['submission_id' => $old->id, 'workflow_step_id' => $step->id, 'decision' => 'approved', 'decided_at' => '2026-10-01']);
    $response = $this->actingAs(reportActor())->get(route('reports.index', reportPeriod()))->assertOk();
    expect($response->viewData('total'))->toBe(2)->and((int) $response->viewData('decisions')['approved'])->toBe(1);
});

test('login builder and public deletion are audited without credential or content payloads', function () {
    $admin = reportActor();
    Event::dispatch(new Login('web', $admin, false));
    $this->actingAs($admin)->post(route('questionnaires.store'), ['title' => 'Survey', 'slug' => 'audit-survey', 'access_type' => 'PUBLIC', 'is_active' => false])->assertSessionHasNoErrors();
    $survey = Questionnaire::where('slug', 'audit-survey')->first();
    $this->post(route('questionnaires.questions.store', $survey), ['question_text' => 'Private prompt content', 'question_type' => 'text', 'is_required' => true])->assertSessionHasNoErrors();
    $category = PostCategory::create(['name' => 'Berita', 'slug' => 'berita-audit']);
    $post = Post::create(['category_id' => $category->id, 'author_id' => $admin->id, 'title' => 'Private draft body', 'slug' => 'audit-draft', 'content' => 'DO NOT STORE THIS BODY', 'status' => 'DRAFT']);
    $this->delete(route('public-content.destroy', ['news', $post->id]))->assertRedirect();
    foreach (['LOGIN', 'QUESTIONNAIRE_BUILDER_UPDATED', 'PUBLIC_CONTENT_DELETED'] as $event) {
        expect(AuditLog::where('event', $event)->exists())->toBeTrue();
    }
    expect(AuditLog::all()->toJson())->not->toContain('DO NOT STORE THIS BODY')->not->toContain('Private prompt content')->not->toContain($admin->password);
});

test('a failed service configuration audit rolls back the administrative change', function () {
    $admin = reportActor();
    $division = Division::factory()->create();
    Event::listen('eloquent.creating: '.AuditLog::class, function (AuditLog $log) {
        if ($log->event === 'SERVICE_CONFIGURATION_SAVED') {
            throw new RuntimeException('Simulated audit failure');
        }
    });
    try {
        $this->actingAs($admin)->post(route('services.store'), ['name' => 'Service rejected transaction', 'code' => 'TXAUDIT', 'slug' => 'tx-audit', 'division_id' => $division->id, 'allow_guest' => false, 'is_confidential' => false, 'is_active' => true])->assertStatus(500);
    } finally {
        Event::forget('eloquent.creating: '.AuditLog::class);
    }
    expect(ServiceType::where('code', 'TXAUDIT')->exists())->toBeFalse();
});
