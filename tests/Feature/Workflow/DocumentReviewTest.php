<?php

use App\Actions\Submissions\AdvanceSubmissionWorkflowAction;
use App\Actions\Submissions\CreateSubmissionAction;
use App\Actions\Submissions\EndorseDocumentAction;
use App\Actions\Submissions\SaveDocumentReviewAction;
use App\Actions\Submissions\SaveSigningAssetsAction;
use App\Actions\Submissions\UploadSubmissionFileAction;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\SigningAsset;
use App\Models\Submission;
use App\Models\SubmissionContactSetting;
use App\Models\SubmissionDocumentEndorsement;
use App\Models\SubmissionFile;
use App\Models\SubmissionReview;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\DocumentEndorsement;
use App\Services\Submissions\SubmissionWhatsApp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;
use Symfony\Component\Process\Process;

function drPdf(): UploadedFile
{
    $pdf = new FPDF;
    $pdf->AddPage();
    $pdf->SetFont('Helvetica', '', 16);
    $pdf->Text(20, 30, 'Dokumen pengajuan QA');
    $pdf->AddPage('L');
    $pdf->Text(20, 30, 'Halaman dua');

    return UploadedFile::fake()->createWithContent('pengajuan.pdf', $pdf->Output('S'));
}

function drInput(Submission $submission, array $extra = []): array
{
    $file = $submission->files()->where('is_current', true)->sole();

    return array_replace(['request_key' => (string) Str::uuid(), 'expected_epoch' => (int) $submission->fresh()->getAttribute('review_epoch'),
        'expected_sha256' => hash('sha256', Storage::disk('submissions')->get($file->file_path)), 'operation' => 'approved', 'visibility' => 'APPLICANT', 'annotations' => []], $extra);
}

function drFinal(Submission $submission, User $admin, User $division, User $head): Submission
{
    foreach ([$admin, $division, $head] as $actor) {
        $submission = app(AdvanceSubmissionWorkflowAction::class)->execute($submission, $actor, 'approved');
    }

    return $submission;
}

function drSignature(Submission $submission, array $extra = []): array
{
    $head = User::role('kepala_lpka')->oldest('id')->firstOrFail();
    $assets = SigningAsset::where('user_id', $head->id)->where('is_current', true)->get()->keyBy('kind');

    return array_replace(['request_key' => (string) Str::uuid(), 'expected_sha256' => drInput($submission)['expected_sha256'], 'confirmed' => '1',
        'signature_asset_id' => $assets['signature']->id, 'stamp_asset_id' => $assets['stamp']->id,
        'signature_page' => 2, 'signature_x' => .6, 'signature_y' => .6, 'signature_w' => .25, 'signature_h' => .2,
        'stamp_page' => 2, 'stamp_x' => .5, 'stamp_y' => .65, 'stamp_w' => .15, 'stamp_h' => .2], $extra);
}

// A retained pre-policy-change row, not a call through the now-forbidden Kabag API.
function drLegacyDivisionCopy(Submission $submission, User $chief): SubmissionDocumentEndorsement
{
    $disk = Storage::disk('submissions');
    $file = $submission->files()->where('is_current', true)->sole();
    $signature = UploadedFile::fake()->image('legacy.png', 240, 80);
    $stamp = UploadedFile::fake()->image('legacy-stamp.png', 100, 100);
    $images = [];
    foreach (['signature' => $signature, 'stamp' => $stamp] as $kind => $image) {
        $images[$kind] = $disk->putFileAs('endorsements/'.$submission->id, $image, bin2hex(random_bytes(20)).'.png');
    }
    $pdf = new Fpdi;
    $pages = $pdf->setSourceFile($disk->path($file->file_path));
    for ($page = 1; $page <= $pages; $page++) {
        $template = $pdf->importPage($page);
        $size = $pdf->getTemplateSize($template);
        $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
        $pdf->useTemplate($template);
        if ($page === 2) {
            $pdf->Image($disk->path($images['signature']), 30, 130, 60, 20);
            $pdf->Image($disk->path($images['stamp']), 95, 130, 25, 25);
        }
    }
    $bytes = $pdf->Output('S');
    $path = 'endorsements/'.$submission->id.'/'.bin2hex(random_bytes(20)).'.pdf';
    $disk->put($path, $bytes);

    return SubmissionDocumentEndorsement::create(['submission_id' => $submission->id, 'submission_file_id' => $file->id,
        'submission_approval_id' => $submission->approvals()->latest('id')->firstOrFail()->id, 'signer_id' => $chief->id,
        'request_key' => (string) Str::uuid(), 'request_hash' => hash('sha256', $path), 'source_sha256' => hash('sha256', $disk->get($file->file_path)),
        'file_sha256' => hash('sha256', $bytes), 'file_size' => strlen($bytes), 'file_path' => $path,
        'signature_path' => $images['signature'], 'stamp_path' => $images['stamp'], 'placements' => [], 'created_at' => now()]);
}

beforeEach(function () {
    Storage::fake('submissions');
    $this->division = Division::factory()->create();
    $this->student = User::factory()->create()->assignRole('mahasiswa');
    $this->admin = User::factory()->create()->assignRole('super_admin');
    $this->chief = User::factory()->create(['division_id' => $this->division->id])->assignRole('kepala_bagian');
    $this->head = User::factory()->create()->assignRole('kepala_lpka');
    app(SaveSigningAssetsAction::class)->execute($this->head, ['signature' => UploadedFile::fake()->image('signature.png', 240, 80), 'stamp' => UploadedFile::fake()->image('stamp.png', 100, 100)]);
    $this->service = ServiceType::factory()->create(['division_id' => $this->division->id]);
    foreach (['super_admin', 'kepala_bagian', 'kepala_lpka'] as $i => $role) {
        ServiceWorkflowStep::factory()->for($this->service)->create(['step_order' => $i + 1, 'role_key' => $role]);
    }
    $this->requirement = ServiceRequirement::factory()->for($this->service)->create(['allowed_extensions' => ['pdf'], 'max_size_mb' => 20]);
    $this->submission = app(CreateSubmissionAction::class)->execute($this->service, ['title' => 'Pemeriksaan pengajuan'], [$this->requirement->id => drPdf()], $this->student, true);
    $this->file = $this->submission->files()->sole();
});

test('all authorized reviewers retain monitoring after forwarding without gaining another reviewer turn', function () {
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission, $this->admin, 'approved');
    $this->actingAs($this->admin)->get(route('workflow.queue'))->assertOk()->assertDontSee($this->submission->title);
    foreach ([$this->admin, $this->chief, $this->head] as $actor) {
        $this->actingAs($actor)->get(route('workflow.queue', ['scope' => 'all']))->assertOk()->assertSee($this->submission->title)->assertSee('Semua Pengajuan')->assertSee('Antrean saya');
    }
    $this->actingAs($this->head)->post(route('submissions.document-review.store', [$this->submission, $this->file]), drInput($this->submission))->assertForbidden();
    $foreign = User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole('kepala_bagian');
    $this->actingAs($foreign)->get(route('workflow.queue', ['scope' => 'all']))->assertOk()->assertDontSee($this->submission->title);
    $this->get(route('submissions.document-review', [$this->submission, $this->file]))->assertForbidden();
});

test('PDF review supports division revision applicant correction and preserved versions before head approval', function () {
    $input = drInput($this->submission);
    $input['expected_epoch'] = (string) $input['expected_epoch']; // A browser posts hidden fields as strings.
    $this->actingAs($this->admin)->post(route('submissions.document-review.store', [$this->submission, $this->file]), $input)->assertRedirect(route('submissions.show', $this->submission));
    $mark = ['page' => 2, 'tool' => 'red', 'x' => .1, 'y' => .2, 'w' => .2, 'h' => .1];
    $revision = drInput($this->submission, ['operation' => 'revision_requested', 'annotations' => [$mark]]);
    $this->actingAs($this->chief)->post(route('submissions.document-review.store', [$this->submission, $this->file]), $revision)->assertSessionHasNoErrors()->assertRedirect();
    expect($this->submission->fresh()->status)->toBe('REVISION_REQUIRED');
    $this->actingAs($this->student)->get(route('submissions.document-review', [$this->submission, $this->file]))->assertOk()->assertSee('Silakan perbaiki dokumen sesuai tanda koreksi pada PDF.')->assertDontSee('data-pdf-review-form', false);
    $old = Storage::disk('submissions')->get($this->file->file_path);
    $new = app(UploadSubmissionFileAction::class)->execute($this->submission->fresh(), $this->requirement->id, drPdf(), $this->student);
    expect($new->version)->toBe(2)->and(Storage::disk('submissions')->get($this->file->file_path))->toBe($old);
    $this->actingAs($this->chief)->get(route('submissions.document-review', [$this->submission, $new]))->assertOk()->assertViewHas('annotations', []);
    $this->post(route('submissions.document-review.store', [$this->submission, $this->file]), drInput($this->submission))->assertConflict();
    app(SaveDocumentReviewAction::class)->execute($this->chief, $this->submission, $new, drInput($this->submission));
    app(SaveDocumentReviewAction::class)->execute($this->head, $this->submission, $new, drInput($this->submission));
    expect($this->submission->fresh()->status)->toBe('COMPLETED')->and($this->submission->approvals()->count())->toBe(4);
});

test('identical PDF decision retry does not duplicate reviews approvals or notifications and changed replay fails', function () {
    $data = drInput($this->submission);
    $action = app(SaveDocumentReviewAction::class);
    $first = $action->execute($this->admin, $this->submission, $this->file, $data);
    $notifications = DB::table('notifications')->count();
    $again = $action->execute($this->admin, $this->submission, $this->file, $data);
    expect($again->id)->toBe($first->id)->and(SubmissionReview::count())->toBe(1)->and($this->submission->approvals()->count())->toBe(1)->and(DB::table('notifications')->count())->toBe($notifications);
    $this->actingAs($this->admin)->post(route('submissions.document-review.store', [$this->submission, $this->file]), array_replace($data, ['applicant_message' => 'Berubah']))->assertConflict();
});

test('internal annotations never reach applicant and serialized geometry remains unchanged', function () {
    $mark = ['page' => 1, 'tool' => 'pen', 'x' => .1, 'y' => .1, 'w' => 0, 'h' => 0, 'points' => [['x' => .1, 'y' => .1], ['x' => .2, 'y' => .2]], 'comment' => 'INTERNAL_MARK'];
    app(SaveDocumentReviewAction::class)->execute($this->admin, $this->submission, $this->file, drInput($this->submission, ['visibility' => 'INTERNAL', 'annotations' => [$mark], 'applicant_message' => 'INTERNAL_BODY']));
    $this->actingAs($this->student)->get(route('submissions.document-review', [$this->submission, $this->file]))->assertOk()->assertDontSee('INTERNAL_MARK')->assertDontSee('INTERNAL_BODY')->assertViewHas('annotations', []);
    $this->actingAs($this->chief)->get(route('submissions.document-review', [$this->submission, $this->file]))->assertOk()->assertSee('INTERNAL_MARK');
    expect(SubmissionReview::sole()->annotations()->sole()->getAttribute('geometry')['points'])->toBe($mark['points']);
});

test('invalid marks notes pages and stale content cannot change workflow', function (array $extra) {
    $this->actingAs($this->admin)->post(route('submissions.document-review.store', [$this->submission, $this->file]), drInput($this->submission, $extra))->assertSessionHasErrors();
    expect(SubmissionReview::count())->toBe(0)->and($this->submission->approvals()->count())->toBe(0);
})->with([
    [['operation' => 'revision_requested']], [['operation' => 'rejected']],
    [['annotations' => [['page' => 3, 'tool' => 'red', 'x' => .1, 'y' => .1, 'w' => .1, 'h' => .1]]]],
    [['annotations' => [['page' => 1, 'tool' => 'red', 'x' => .9, 'y' => .1, 'w' => .2, 'h' => .1]]]],
    [['operation' => 'revision_requested', 'visibility' => 'INTERNAL', 'applicant_message' => 'Secret']],
]);

test('review source and version association are private and tampered bytes fail safely', function () {
    $this->get(route('submissions.document-review.source', [$this->submission, $this->file]))->assertRedirect(route('login'));
    $this->actingAs($this->student)->get(route('submissions.document-review.source', [$this->submission, $this->file]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $other = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($other)->get(route('submissions.document-review.source', [$this->submission, $this->file]))->assertForbidden();
    $data = drInput($this->submission);
    Storage::disk('submissions')->put($this->file->file_path, Storage::disk('submissions')->get($this->file->file_path)."\n% changed");
    $this->actingAs($this->admin)->post(route('submissions.document-review.store', [$this->submission, $this->file]), $data)->assertConflict();
});

test('only the actual final head approver can explicitly create a stamped copy while preserving source', function () {
    $submission = drFinal($this->submission, $this->admin, $this->chief, $this->head);
    $source = Storage::disk('submissions')->get($this->file->file_path);
    $data = drSignature($submission);
    foreach ([$this->admin, $this->chief, $this->student, User::factory()->create()->assignRole('kepala_lpka')] as $actor) {
        $this->actingAs($actor)->post(route('submissions.document-review.endorse', [$submission, $this->file]), $data)->assertForbidden();
    }
    $this->actingAs($this->head)->get(route('submissions.document-review', [$submission, $this->file]))->assertOk()->assertSee('data-pdf-endorse-form', false);
    $this->post(route('submissions.document-review.endorse', [$submission, $this->file]), $data)->assertSessionHasNoErrors()->assertRedirect();
    $record = SubmissionDocumentEndorsement::sole();
    expect(Storage::disk('submissions')->get($this->file->file_path))->toBe($source)->and($this->file->fresh()->is_current)->toBeTrue()->and($submission->approvals()->count())->toBe(3);
    $copy = Storage::disk('submissions')->get($record->getAttribute('file_path'));
    expect($copy)->toStartWith('%PDF-')->toContain('/Subtype /Image');
    $this->actingAs($this->student)->get(route('submissions.endorsed.download', $record))->assertOk();
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->get(route('submissions.endorsed.download', $record))->assertForbidden();
    $again = app(EndorseDocumentAction::class)->execute($this->head, $submission, $this->file, $data);
    expect($again->id)->toBe($record->id)->and(SubmissionDocumentEndorsement::count())->toBe(1)->and(AuditLog::where('event', 'SUBMISSION_PDF_ENDORSED')->count())->toBe(1);
});

test('head cannot sign before final decision and invalid placements or unconfirmed images do not persist', function () {
    $this->actingAs($this->head)->post(route('submissions.document-review.endorse', [$this->submission, $this->file]), drSignature($this->submission))->assertForbidden();
    drFinal($this->submission, $this->admin, $this->chief, $this->head);
    foreach ([['confirmed' => '0'], ['signature_x' => .9, 'signature_w' => .3], ['signature_page' => 3], ['signature' => UploadedFile::fake()->createWithContent('bad.svg', '<svg/>')]] as $extra) {
        $this->post(route('submissions.document-review.endorse', [$this->submission, $this->file]), drSignature($this->submission, $extra))->assertSessionHasErrors();
    }
    expect(SubmissionDocumentEndorsement::count())->toBe(0)->and(Storage::disk('submissions')->allFiles('endorsements'))->toBe([]);
});

test('completed monitoring keeps division scope and cannot reopen a finished decision', function () {
    drFinal($this->submission, $this->admin, $this->chief, $this->head);
    foreach ([$this->admin, $this->chief, $this->head] as $actor) {
        $this->actingAs($actor)->get(route('workflow.queue', ['scope' => 'all', 'status' => 'COMPLETED']))->assertOk()->assertSee($this->submission->title);
        $this->get(route('workflow.queue'))->assertOk()->assertDontSee($this->submission->title);
        $this->post(route('submissions.document-review.store', [$this->submission, $this->file]), drInput($this->submission))->assertForbidden();
    }
    expect($this->submission->approvals()->count())->toBe(3);
});

test('interactive forms are refused instead of silently flattened into a signed copy', function () {
    drFinal($this->submission, $this->admin, $this->chief, $this->head);
    $pdf = new class extends FPDF
    {
        protected function _putcatalog(): void
        {
            parent::_putcatalog();
            $this->_put('/AcroForm << /Fields [] >>');
        }
    };
    $pdf->AddPage();
    Storage::disk('submissions')->put($this->file->file_path, $pdf->Output('S'));
    $this->actingAs($this->head)->post(route('submissions.document-review.endorse', [$this->submission, $this->file]), drSignature($this->submission))->assertSessionHasErrors('file');
    expect(SubmissionDocumentEndorsement::count())->toBe(0)->and(Storage::disk('submissions')->allFiles('endorsements'))->toBe([]);
});

test('failed audit rolls back endorsements and cleans only its newly generated files', function () {
    $submission = drFinal($this->submission, $this->admin, $this->chief, $this->head);
    $before = Storage::disk('submissions')->allFiles();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('audit unavailable'));
    expect(fn () => app(EndorseDocumentAction::class)->execute($this->head, $submission, $this->file, drSignature($submission)))->toThrow(RuntimeException::class);
    expect(Storage::disk('submissions')->allFiles())->toBe($before)->and(SubmissionDocumentEndorsement::count())->toBe(0);
});

test('WhatsApp confirmations use actual saved contact and actor actions without sending or exposing confidential content', function () {
    SubmissionContactSetting::create(['key' => 'submission', 'recipient_name' => 'Admin', 'phone' => '6281234567890', 'is_active' => true]);
    $wa = app(SubmissionWhatsApp::class);
    $studentUrl = $wa->forSubmission($this->student, $this->submission);
    expect($studentUrl)->toStartWith('https://wa.me/6281234567890?text=')->toContain(rawurlencode($this->submission->tracking_code));
    expect($wa->forSubmission($this->chief, $this->submission))->toBeNull();
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission, $this->admin, 'approved');
    expect($wa->forSubmission($this->admin, $this->submission->fresh()))->toContain(rawurlencode('Disetujui pada tahap saya'));
    $this->actingAs($this->student)->get(route('submissions.show', $this->submission))->assertOk()->assertSee('Konfirmasi Unggahan via WhatsApp')->assertSee('rel="noopener noreferrer"', false);
    $this->submission->update(['is_confidential' => true]);
    expect($wa->forSubmission($this->student, $this->submission))->toBeNull();
});

test('browser validation returns to the reader even after PDF source replaced the session previous URL', function () {
    $reader = route('submissions.document-review', [$this->submission, $this->file]);
    $source = route('submissions.document-review.source', [$this->submission, $this->file]);
    $this->actingAs($this->admin)->get($reader)->assertOk();
    $this->get($source, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
    expect(session()->previousUrl())->toBe($reader);
    $this->get($source)->assertOk();
    expect(session()->previousUrl())->toBe($source);
    $this->post(route('submissions.document-review.store', [$this->submission, $this->file]), drInput($this->submission, ['operation' => 'rejected']))
        ->assertRedirect($reader)->assertSessionHasErrors('applicant_message')->assertHeaderMissing('Content-Disposition');
    // Also cover validation thrown inside the action, not just FormRequest rules.
    $data = drInput($this->submission, ['annotations' => [['page' => 3, 'tool' => 'red', 'x' => .1, 'y' => .1, 'w' => .1, 'h' => .1]]]);
    $this->withSession(['_previous.url' => $source])->post(route('submissions.document-review.store', [$this->submission, $this->file]), $data)
        ->assertRedirect($reader)->assertSessionHasErrors('annotations');
    expect($this->submission->approvals()->count())->toBe(0);
});

test('JSON decisions report errors inline and final head approval leads directly to signature placement', function () {
    $url = route('submissions.document-review.store', [$this->submission, $this->file]);
    $this->actingAs($this->admin)->postJson($url, drInput($this->submission, ['operation' => 'rejected']))->assertUnprocessable()->assertJsonValidationErrors('applicant_message')->assertHeaderMissing('Content-Disposition');
    $this->actingAs($this->admin)->postJson($url, drInput($this->submission))->assertOk()->assertJsonPath('redirect', route('submissions.show', $this->submission));
    $next = route('submissions.show', [$this->submission, 'document_file' => $this->file->id]).'#document-signature';
    $this->actingAs($this->chief)->postJson($url, drInput($this->submission))->assertOk()->assertJsonPath('redirect', route('submissions.show', $this->submission));
    $data = drInput($this->submission);
    $this->actingAs($this->head)->postJson($url, $data)->assertOk()->assertJsonPath('redirect', $next)->assertHeaderMissing('Content-Disposition');
    $this->postJson($url, $data)->assertOk()->assertJsonPath('redirect', $next);
    expect($this->submission->approvals()->count())->toBe(3);
    $this->get(route('submissions.document-review', [$this->submission, $this->file]))->assertOk()->assertSee('id="document-signature"', false);
    $this->postJson(route('submissions.document-review.endorse', [$this->submission, $this->file]), drSignature($this->submission))->assertOk()->assertJsonPath('redirect', route('submissions.show', $this->submission));
});

test('compressed cross-reference PDFs support review and head endorsement without changing original bytes', function () {
    $disk = Storage::disk('submissions');
    $source = $disk->path($this->file->file_path);
    $compressed = $source.'.compressed';
    (new Process([(string) config('document-review.qpdf_binary'), '--object-streams=generate', '--force-version=1.7', '--', $source, $compressed]))->mustRun();
    $bytes = file_get_contents($compressed);
    unlink($compressed);
    $disk->put($this->file->file_path, $bytes);
    $this->file->update(['file_size' => strlen($bytes)]);
    expect(fn () => (new Fpdi)->setSourceFile($source))->toThrow(CrossReferenceException::class);
    $binary = config('document-review.qpdf_binary');
    config(['document-review.qpdf_binary' => storage_path('framework/missing-qpdf')]);
    $this->actingAs($this->admin)->postJson(route('submissions.document-review.store', [$this->submission, $this->file]), drInput($this->submission))
        ->assertUnprocessable()->assertJsonValidationErrors('file');
    expect($this->submission->approvals()->count())->toBe(0)->and(glob(storage_path('framework/pdf-review/*/readable.pdf')))->toBe([]);
    config(['document-review.qpdf_binary' => $binary]);
    foreach ([$this->admin, $this->chief, $this->head] as $actor) {
        $this->actingAs($actor)->postJson(route('submissions.document-review.store', [$this->submission, $this->file]), drInput($this->submission))->assertOk();
    }
    $this->actingAs($this->head)->post(route('submissions.document-review.endorse', [$this->submission, $this->file]), drSignature($this->submission))->assertSessionHasNoErrors()->assertRedirect();
    expect($disk->get($this->file->file_path))->toBe($bytes)->and(SubmissionDocumentEndorsement::count())->toBe(1);
    expect(glob(storage_path('framework/pdf-review/*/readable.pdf')))->toBe([]);
});

test('unsupported PDF processing leaves review data untouched and displays an error rather than a file response', function () {
    $disk = Storage::disk('submissions');
    $disk->put($this->file->file_path, "%PDF-1.7\ninvalid parser data");
    $data = drInput($this->submission);
    $this->actingAs($this->admin)->postJson(route('submissions.document-review.store', [$this->submission, $this->file]), $data)
        ->assertUnprocessable()->assertJsonValidationErrors('file')->assertHeaderMissing('Content-Disposition');
    expect(SubmissionReview::count())->toBe(0)->and($this->submission->approvals()->count())->toBe(0);
});

test('signature validation also returns to the reader instead of following the last PDF source request', function () {
    drFinal($this->submission, $this->admin, $this->chief, $this->head);
    $reader = route('submissions.document-review', [$this->submission, $this->file]);
    $source = route('submissions.document-review.source', [$this->submission, $this->file]);
    $this->actingAs($this->head)->get($source)->assertOk();
    $this->post(route('submissions.document-review.endorse', [$this->submission, $this->file]), drSignature($this->submission, ['confirmed' => '0']))
        ->assertRedirect($reader)->assertSessionHasErrors('confirmed')->assertHeaderMissing('Content-Disposition');
    $this->withSession(['_previous.url' => $source])->post(route('submissions.document-review.endorse', [$this->submission, $this->file]), drSignature($this->submission, ['signature_x' => .9]))
        ->assertRedirect($reader)->assertSessionHasErrors('signature');
    expect(SubmissionDocumentEndorsement::count())->toBe(0);
});

test('submission detail opens its PDF directly and selects only its own current document', function () {
    $requirement = ServiceRequirement::factory()->for($this->service)->create(['document_code' => 'RAB', 'allowed_extensions' => ['pdf']]);
    $path = 'submissions/'.$this->submission->id.'/RAB/'.Str::random(40).'.pdf';
    $upload = drPdf();
    $bytes = file_get_contents($upload->getPathname());
    Storage::disk('submissions')->put($path, $bytes);
    $second = $this->submission->files()->create(['service_requirement_id' => $requirement->id, 'document_category' => 'RAB', 'original_name' => 'RAB.pdf', 'stored_name' => basename($path), 'file_path' => $path, 'mime_type' => 'application/pdf', 'file_size' => strlen($bytes), 'version' => 1, 'is_current' => true]);
    $this->actingAs($this->admin)->get(route('submissions.show', $this->submission))->assertOk()->assertSee('data-pdf-review', false)
        ->assertSee('data-pdf-review-form', false)->assertDontSee('Keputusan tanpa koreksi PDF')->assertDontSee('Tindakan tahap ini')
        ->assertDontSee('action="'.route('workflow.decide', $this->submission).'"', false);
    $this->get(route('submissions.show', [$this->submission, 'document_file' => $second->id]))->assertOk()->assertViewHas('pdfReview', fn ($data) => $data['file']->id === $second->id);
    $foreign = SubmissionFile::factory()->create();
    $this->get(route('submissions.show', [$this->submission, 'document_file' => $foreign->id]))->assertNotFound();
    $this->actingAs($this->student)->get(route('submissions.show', $this->submission))->assertOk()->assertSee('data-pdf-review', false)->assertDontSee('data-pdf-review-form', false);
    Storage::disk('submissions')->delete($this->file->file_path);
    $this->actingAs($this->admin)->get(route('submissions.show', [$this->submission, 'document_file' => $this->file->id]))->assertOk()->assertSee('PDF belum dapat ditampilkan')->assertDontSee('action="'.route('workflow.decide', $this->submission).'"', false);
});

test('non PDF services retain their configured decision form', function () {
    $this->file->update(['mime_type' => 'application/msword']);
    $this->actingAs($this->admin)->get(route('submissions.show', $this->submission))->assertOk()->assertSee('Tindakan tahap ini')->assertDontSee('data-pdf-review', false);
});

test('comment numbers stay stable across pages reloads and internal visibility boundaries', function () {
    $ids = [];
    for ($i = 1; $i <= 13; $i++) {
        $review = SubmissionReview::create(['submission_id' => $this->submission->id, 'submission_file_id' => $this->file->id, 'reviewer_id' => $this->admin->id,
            'request_key' => (string) Str::uuid(), 'request_hash' => hash('sha256', (string) $i), 'file_sha256' => drInput($this->submission)['expected_sha256'],
            'operation' => 'approved', 'visibility' => $i === 7 ? 'INTERNAL' : 'APPLICANT', 'created_at' => now()]);
        $ids[$i] = $review->annotations()->create(['page' => $i % 2 + 1, 'tool' => 'comment', 'geometry' => ['x' => .2, 'y' => .3, 'w' => 0, 'h' => 0], 'comment' => $i === 7 ? 'Secret internal' : 'Komentar '.$i, 'created_at' => now()])->id;
    }
    $url = route('submissions.document-review', [$this->submission, $this->file]);
    $staff = $this->actingAs($this->admin)->get($url)->assertOk()->viewData('annotations');
    expect(collect($staff)->firstWhere('id', $ids[7])['comment_number'])->toBe('I1')->and(collect($staff)->firstWhere('id', $ids[13])['comment_number'])->toBe('12');
    $student = $this->actingAs($this->student)->get($url)->assertOk()->assertDontSee('Secret internal')->assertViewHas('nextCommentNumber', 13)->viewData('annotations');
    expect(collect($student)->firstWhere('id', $ids[13])['comment_number'])->toBe('12');
    $older = $this->get($url.'?review_page=2')->assertOk()->viewData('annotations');
    expect(collect($older)->firstWhere('id', $ids[1])['comment_number'])->toBe('1');
    $again = $this->get($url)->assertOk()->viewData('annotations');
    expect(collect($again)->firstWhere('id', $ids[13])['comment_number'])->toBe('12');
});

test('historical division signatures are retained while new signing is restricted to the final head', function () {
    $url = route('submissions.document-review.endorse', [$this->submission, $this->file]);
    $this->actingAs($this->chief)->post($url, drSignature($this->submission))->assertForbidden();
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission, $this->admin, 'approved');
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission->fresh(), $this->chief, 'approved');
    $data = drSignature($this->submission, ['signature_x' => .1, 'stamp_x' => .2]);
    foreach ([$this->admin, User::factory()->create(['division_id' => $this->division->id])->assignRole('kepala_bagian'), User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole('kepala_bagian')] as $actor) {
        $this->actingAs($actor)->post($url, $data)->assertForbidden();
    }
    $this->actingAs($this->chief)->get(route('submissions.show', $this->submission))->assertOk()->assertDontSee('data-pdf-endorse-form', false);
    $this->post($url, $data)->assertForbidden();
    $divisionCopy = drLegacyDivisionCopy($this->submission, $this->chief);
    $before = Storage::disk('submissions')->get($divisionCopy->getAttribute('file_path'));
    expect($divisionCopy->getAttribute('signer_id'))->toBe($this->chief->id)->and($divisionCopy->getAttribute('source_endorsement_id'))->toBeNull();
    $source = route('submissions.document-review.source', [$this->submission, $this->file, 'salinan' => $divisionCopy->id]);
    $this->actingAs($this->head)->get($source)->assertOk();
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission->fresh(), $this->head, 'approved');
    $this->actingAs($this->chief)->post($url, drSignature($this->submission))->assertForbidden();
    $this->actingAs($this->head)->get(route('submissions.show', $this->submission))->assertOk()->assertViewHas('pdfReview', fn ($data) => $data['baseEndorsement']->id === $divisionCopy->id);
    $this->post($url, drSignature($this->submission))->assertSessionHasNoErrors()->assertRedirect();
    $headCopy = SubmissionDocumentEndorsement::latest('id')->firstOrFail();
    expect($headCopy->getAttribute('source_endorsement_id'))->toBe($divisionCopy->id)->and(Storage::disk('submissions')->get($divisionCopy->getAttribute('file_path')))->toBe($before);
    expect(substr_count(Storage::disk('submissions')->get($headCopy->getAttribute('file_path')), '/Subtype /Image'))->toBe(4)->and($this->submission->approvals()->count())->toBe(3);
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->get($source)->assertForbidden();
});

test('tampered earlier signature copy cannot be used as the base of a head copy', function () {
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission, $this->admin, 'approved');
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission->fresh(), $this->chief, 'approved');
    $base = drLegacyDivisionCopy($this->submission, $this->chief);
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission->fresh(), $this->head, 'approved');
    Storage::disk('submissions')->put($base->getAttribute('file_path'), 'tampered');
    $this->actingAs($this->head)->postJson(route('submissions.document-review.endorse', [$this->submission, $this->file]), drSignature($this->submission))->assertConflict();
    expect(SubmissionDocumentEndorsement::count())->toBe(1);
});

test('revision and a replacement PDF do not inherit a previous versions signature', function () {
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission, $this->admin, 'approved');
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission->fresh(), $this->chief, 'approved');
    $base = drLegacyDivisionCopy($this->submission, $this->chief);
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission->fresh(), $this->head, 'revision_requested', 'Perbaiki isi.', [$this->requirement->id]);
    $this->actingAs($this->chief)->post(route('submissions.document-review.endorse', [$this->submission, $this->file]), drSignature($this->submission))->assertForbidden();
    $new = app(UploadSubmissionFileAction::class)->execute($this->submission->fresh(), $this->requirement->id, drPdf(), $this->student);
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission->fresh(), $this->head, 'approved');
    $copy = app(EndorseDocumentAction::class)->execute($this->head, $this->submission, $new, drSignature($this->submission));
    expect($copy->getAttribute('source_endorsement_id'))->toBeNull()->and($copy->getAttribute('submission_file_id'))->toBe($new->id);
    expect(Storage::disk('submissions')->exists($base->getAttribute('file_path')))->toBeTrue()->and($this->file->fresh()->is_current)->toBeFalse();
});

test('division signing is denied regardless of a previous own approval or mixed head role', function () {
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission, $this->admin, 'approved');
    app(AdvanceSubmissionWorkflowAction::class)->execute($this->submission->fresh(), $this->chief, 'approved');
    $access = app(DocumentEndorsement::class);
    expect($access->approval($this->chief->fresh(), $this->submission->fresh(), $this->file))->toBeNull();
    $this->chief->update(['is_active' => false]);
    expect($access->approval($this->chief->fresh(), $this->submission->fresh(), $this->file))->toBeNull();
    $this->chief->update(['is_active' => true]);
    $this->chief->assignRole('kepala_lpka');
    expect($access->approval($this->chief->fresh(), $this->submission->fresh(), $this->file))->toBeNull();
    $this->chief->removeRole('kepala_lpka');
    $this->chief->roles->first()->revokePermissionTo('review-division-submission');
    $this->actingAs($this->chief)->post(route('submissions.document-review.endorse', [$this->submission, $this->file]), drSignature($this->submission))->assertForbidden();
    expect(SubmissionDocumentEndorsement::count())->toBe(0);
});

test('division final workflows stay complete without granting new signing authority or inventing a head step', function () {
    $service = ServiceType::factory()->create(['division_id' => $this->division->id]);
    foreach (['super_admin', 'kepala_bagian'] as $i => $role) {
        ServiceWorkflowStep::factory()->for($service)->create(['step_order' => $i + 1, 'role_key' => $role]);
    }
    $requirement = ServiceRequirement::factory()->for($service)->create(['allowed_extensions' => ['pdf']]);
    $submission = app(CreateSubmissionAction::class)->execute($service, ['title' => 'Layanan akhir bagian'], [$requirement->id => drPdf()], $this->student, true);
    $file = $submission->files()->sole();
    foreach ([$this->admin, $this->chief] as $actor) {
        app(AdvanceSubmissionWorkflowAction::class)->execute($submission->fresh(), $actor, 'approved');
    }
    $data = drSignature($submission);
    $this->actingAs($this->head)->post(route('submissions.document-review.endorse', [$submission, $file]), $data)->assertForbidden();
    $this->actingAs($this->chief)->post(route('submissions.document-review.endorse', [$submission, $file]), $data)->assertForbidden();
    expect($submission->fresh()->status)->toBe('COMPLETED')->and($service->workflowSteps()->count())->toBe(2)->and(SubmissionDocumentEndorsement::count())->toBe(0);
});

test('head reuses configured private images and changing configuration never alters a signed copy', function () {
    drFinal($this->submission, $this->admin, $this->chief, $this->head);
    $data = drSignature($this->submission);
    $this->actingAs($this->head)->get(route('submissions.document-review', [$this->submission, $this->file]))->assertOk()->assertSee('data-saved-endorsement-image', false)->assertDontSee('type="file"', false);
    $before = Storage::disk('submissions')->allFiles();
    $record = app(EndorseDocumentAction::class)->execute($this->head, $this->submission, $this->file, $data);
    $asset = SigningAsset::findOrFail($data['signature_asset_id']);
    expect($record->getAttribute('signature_path'))->toBe($asset->getAttribute('file_path'))->and($record->getAttribute('signature_asset_id'))->toBe($asset->id);
    expect(Storage::disk('submissions')->allFiles())->toHaveCount(count($before) + 1);
    $bytes = Storage::disk('submissions')->get($record->getAttribute('file_path'));
    app(SaveSigningAssetsAction::class)->execute($this->head, ['signature' => UploadedFile::fake()->image('new.png', 200, 80), 'remove_stamp' => true]);
    expect(Storage::disk('submissions')->get($record->getAttribute('file_path')))->toBe($bytes)->and($asset->fresh()->getAttribute('is_current'))->toBeFalse();
    $retry = app(EndorseDocumentAction::class)->execute($this->head, $this->submission, $this->file, $data);
    expect($retry->id)->toBe($record->id)->and(SubmissionDocumentEndorsement::count())->toBe(1);
});

test('foreign wrong kind stale and tampered configured images cannot sign a document', function () {
    drFinal($this->submission, $this->admin, $this->chief, $this->head);
    $url = route('submissions.document-review.endorse', [$this->submission, $this->file]);
    $other = User::factory()->create()->assignRole('kepala_lpka');
    app(SaveSigningAssetsAction::class)->execute($other, ['signature' => UploadedFile::fake()->image('other.png')]);
    $foreign = SigningAsset::where('user_id', $other->id)->sole();
    $data = drSignature($this->submission);
    $this->actingAs($this->head)->postJson($url, array_replace($data, ['signature_asset_id' => $foreign->id]))->assertUnprocessable()->assertJsonValidationErrors('signature_asset_id');
    $this->postJson($url, array_replace($data, ['signature_asset_id' => $data['stamp_asset_id']]))->assertUnprocessable()->assertJsonValidationErrors('signature_asset_id');
    app(SaveSigningAssetsAction::class)->execute($this->head, ['signature' => UploadedFile::fake()->image('new.png')]);
    $this->postJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors('signature_asset_id');
    $new = drSignature($this->submission);
    $asset = SigningAsset::findOrFail($new['signature_asset_id']);
    Storage::disk('submissions')->put($asset->getAttribute('file_path'), 'tampered');
    $this->postJson($url, $new)->assertConflict();
    expect(SubmissionDocumentEndorsement::count())->toBe(0);
});
