<?php

use App\Actions\Submissions\CreateSubmissionAction;
use App\Actions\Submissions\SubmitSubmissionAction;
use App\Models\Division;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\SubmissionComment;
use App\Models\SubmissionFile;
use App\Models\SubmissionHistory;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

function studentApplicant(): User
{
    return User::factory()->create()->assignRole('mahasiswa');
}

function pdfDocument(string $name = 'proposal.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
}

function guestIdentity(): array
{
    return ['guest_name' => 'Pemohon Tamu', 'guest_nim' => '20260001', 'guest_study_program' => 'Informatika',
        'guest_faculty' => 'Teknik', 'guest_email' => 'pemohon@example.test', 'guest_phone' => '081234567890', 'title' => 'Permohonan layanan', 'description' => 'Isi pribadi'];
}

function configureWorkflow(ServiceType $service, string $role = 'super_admin'): ServiceWorkflowStep
{
    return $service->workflowSteps()->create(['step_order' => 1, 'role_key' => $role, 'name' => 'Tahap pemeriksaan', 'is_required' => true]);
}

beforeEach(function () {
    Storage::fake('submissions');
    RateLimiter::clear('guest-create:127.0.0.1');
    RateLimiter::clear('guest-track:127.0.0.1');
    RateLimiter::clear('guest-track-hour:127.0.0.1');
});

test('mahasiswa can create and submit with server owned routing and histories', function () {
    $student = studentApplicant();
    $service = ServiceType::factory()->create();
    $firstStep = configureWorkflow($service);
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id, 'allowed_extensions' => ['pdf']]);
    $this->actingAs($student)->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Kegiatan mahasiswa', 'intent' => 'submit', 'files' => [$requirement->id => pdfDocument()]])->assertRedirect();
    $submission = Submission::firstOrFail();
    expect($submission->user_id)->toBe($student->id)->and($submission->division_id)->toBe($service->division_id)
        ->and($submission->status)->toBe('SUBMITTED')->and($submission->submitted_at)->not->toBeNull()
        ->and($submission->current_workflow_step_id)->toBe($firstStep->id)
        ->and($submission->histories()->pluck('action')->all())->toBe(['CREATED', 'FILE_UPLOADED', 'SUBMITTED']);
    $this->get(route('submissions.show', $submission))->assertOk()->assertSee('Kegiatan mahasiswa');
    $this->get(route('submissions.history', $submission))->assertOk()->assertSee('Pengajuan dikirim');
});

test('student creation form uses available services and ordered requirement configuration', function () {
    $service = ServiceType::factory()->create(['name' => 'Layanan aktif']);
    ServiceType::factory()->create(['name' => 'Layanan nonaktif tersembunyi', 'is_active' => false]);
    ServiceRequirement::factory()->create(['service_type_id' => $service->id, 'name' => 'Dokumen kedua', 'document_code' => 'SECOND', 'sort_order' => 2, 'is_required' => false]);
    ServiceRequirement::factory()->create(['service_type_id' => $service->id, 'name' => 'Dokumen pertama', 'sort_order' => 1]);
    $this->actingAs(studentApplicant())->get(route('submissions.create', ['service_type_id' => $service->id]))->assertOk()
        ->assertSee('Layanan aktif')->assertDontSee('Layanan nonaktif tersembunyi')->assertSeeInOrder(['Dokumen pertama', 'Dokumen kedua'])
        ->assertSee('Simpan draf')->assertSee('Kirim pengajuan')->assertSee('Opsional');
});

test('inactive drafts cannot be sent or receive new documents', function () {
    $student = studentApplicant();
    $service = ServiceType::factory()->create();
    configureWorkflow($service);
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    $submission = app(CreateSubmissionAction::class)->execute($service, ['title' => 'Draf lama'], [$requirement->id => pdfDocument()], $student, false);
    $service->update(['is_active' => false]);
    $this->actingAs($student)->post(route('submissions.submit', $submission))->assertSessionHasErrors('service_type_id');
    $this->post(route('submissions.files.store', $submission), ['service_requirement_id' => $requirement->id, 'file' => pdfDocument()])->assertSessionHasErrors('service_type_id');
    $this->get(route('submissions.show', $submission))->assertOk();
    expect($submission->fresh()->status)->toBe('DRAFT')->and($submission->files()->count())->toBe(1);
});

test('student drafts may omit required documents but cannot be submitted incomplete', function () {
    $student = studentApplicant();
    $service = ServiceType::factory()->create();
    configureWorkflow($service);
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    $this->actingAs($student)->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Draf', 'intent' => 'draft'])->assertRedirect();
    $submission = Submission::firstOrFail();
    expect($submission->status)->toBe('DRAFT');
    $this->post(route('submissions.submit', $submission))->assertSessionHasErrors('files.'.$requirement->id);
    expect($submission->fresh()->status)->toBe('DRAFT')->and($submission->histories()->count())->toBe(1);
});

test('required and optional requirements drive upload validation', function () {
    $service = ServiceType::factory()->create();
    configureWorkflow($service);
    $required = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    ServiceRequirement::factory()->create(['service_type_id' => $service->id, 'is_required' => false, 'document_code' => 'OPTIONAL']);
    $this->actingAs(studentApplicant())->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Lengkap', 'intent' => 'submit'])->assertSessionHasErrors('files.'.$required->id);
    $this->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Lengkap', 'intent' => 'submit', 'files' => [$required->id => pdfDocument()]])->assertRedirect();
    expect(Submission::count())->toBe(1)->and(SubmissionFile::count())->toBe(1);
});

test('PHP upload failures give Indonesian feedback without creating a submission or replacing retained files', function (int $error) {
    $student = studentApplicant();
    $service = ServiceType::factory()->create();
    configureWorkflow($service);
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id, 'allowed_extensions' => ['pdf']]);
    $source = pdfDocument();
    $failed = new UploadedFile($source->getPathname(), 'proposal.pdf', 'application/pdf', $error, true);
    $message = 'Dokumen gagal diunggah ke server. Pilih ulang berkas dan coba lagi. Jika tetap gagal, hubungi Admin LPKA.';

    $this->actingAs($student)->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Unggahan gagal', 'intent' => 'submit', 'files' => [$requirement->id => $failed]])
        ->assertSessionHasErrors(['files.'.$requirement->id => $message]);
    expect(Submission::count())->toBe(0)->and(SubmissionFile::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toBe([]);

    $submission = app(CreateSubmissionAction::class)->execute($service, ['title' => 'Draf tersimpan'], [$requirement->id => pdfDocument()], $student, false);
    $file = $submission->files()->sole();
    $before = $file->getAttributes();
    $bytes = Storage::disk('submissions')->get($file->file_path);
    $historyCount = $submission->histories()->count();
    $this->post(route('submissions.files.store', $submission), ['service_requirement_id' => $requirement->id, 'file' => $failed])
        ->assertSessionHasErrors(['file' => $message]);
    expect($file->fresh()->getAttributes())->toBe($before)
        ->and(Storage::disk('submissions')->get($file->file_path))->toBe($bytes)
        ->and($submission->files()->count())->toBe(1)
        ->and($submission->histories()->count())->toBe($historyCount);
})->with([UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_INI_SIZE]);

test('students only list their own submissions and cannot read another submission history or files', function () {
    $student = studentApplicant();
    $own = Submission::factory()->create(['user_id' => $student->id, 'title' => 'Judul milik saya']);
    $other = Submission::factory()->create(['user_id' => studentApplicant()->id, 'title' => 'Judul rahasia orang lain']);
    $file = SubmissionFile::factory()->create(['submission_id' => $other->id]);
    $this->actingAs($student)->get(route('submissions.index'))->assertOk()->assertSee($own->title)->assertDontSee($other->title);
    $this->get(route('submissions.show', $other))->assertForbidden();
    $this->get(route('submissions.history', $other))->assertForbidden();
    $this->get(route('submissions.files.download', $file))->assertForbidden();
    $this->post(route('submissions.submit', $other))->assertForbidden();
    $this->post(route('submissions.files.store', $other), ['service_requirement_id' => $file->service_requirement_id, 'file' => pdfDocument()])->assertForbidden();
});

test('non student roles cannot create applicant submissions', function (string $role) {
    $user = User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole($role);
    $service = ServiceType::factory()->create();
    $this->actingAs($user)->get(route('submissions.create'))->assertForbidden();
    $this->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Tidak sah', 'intent' => 'draft'])->assertForbidden();
})->with(['super_admin', 'kepala_bagian', 'kepala_lpka']);

test('guest cannot access authenticated submission pages', function () {
    $submission = Submission::factory()->create();
    $this->get(route('submissions.index'))->assertRedirect(route('login'));
    $this->get(route('submissions.show', $submission))->assertRedirect(route('login'));
});

test('inactive services and divisions reject new submissions', function (bool $inactiveDivision) {
    $service = ServiceType::factory()->create(['is_active' => $inactiveDivision]);
    if ($inactiveDivision) {
        $service->division->update(['is_active' => false]);
    }
    $this->actingAs(studentApplicant())->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Ditolak', 'intent' => 'draft'])->assertSessionHasErrors('service_type_id');
    expect(Submission::count())->toBe(0);
})->with([false, true]);

test('client cannot forge ownership routing status or workflow', function (string $field) {
    $service = ServiceType::factory()->create();
    $this->actingAs(studentApplicant())->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Uji', 'intent' => 'draft', $field => '1'])->assertSessionHasErrors($field);
    expect(Submission::count())->toBe(0);
})->with(['user_id', 'division_id', 'status', 'tracking_code', 'current_workflow_step_id', 'guest_email']);

test('guest submission stores identity without user and submits immediately', function () {
    $service = ServiceType::factory()->create(['allow_guest' => true]);
    configureWorkflow($service);
    $this->get(route('guest-submissions.create', ['service_type_id' => $service->id]))->assertOk()->assertSee('Nama lengkap');
    $this->post(route('guest-submissions.store'), guestIdentity() + ['service_type_id' => $service->id])->assertRedirect(route('guest-submissions.receipt'))->assertSessionHas('tracking_code');
    $submission = Submission::firstOrFail();
    expect($submission->user_id)->toBeNull()->and($submission->guest_email)->toBe('pemohon@example.test')->and($submission->status)->toBe('SUBMITTED')
        ->and($submission->histories()->pluck('action')->all())->toBe(['CREATED', 'SUBMITTED']);
    $this->get(route('guest-submissions.receipt'))->assertOk()->assertSee($submission->tracking_code)->assertHeader('Cache-Control', 'no-store, private');
});

test('guest services must be enabled and active', function (bool $allowGuest, bool $active) {
    $service = ServiceType::factory()->create(['allow_guest' => $allowGuest, 'is_active' => $active]);
    $this->post(route('guest-submissions.store'), guestIdentity() + ['service_type_id' => $service->id])->assertSessionHasErrors('service_type_id');
    expect(Submission::count())->toBe(0);
})->with([[false, true], [true, false]]);

test('guest identity and required files are validated', function () {
    $service = ServiceType::factory()->create(['allow_guest' => true]);
    configureWorkflow($service);
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    $this->post(route('guest-submissions.store'), ['service_type_id' => $service->id, 'title' => 'Tanpa identitas'])->assertSessionHasErrors(['guest_name', 'guest_nim', 'guest_email', 'guest_phone', 'guest_faculty', 'guest_study_program']);
    $this->post(route('guest-submissions.store'), guestIdentity() + ['service_type_id' => $service->id])->assertSessionHasErrors('files.'.$requirement->id);
    $this->post(route('guest-submissions.store'), guestIdentity() + ['service_type_id' => $service->id, 'files' => [$requirement->id => pdfDocument()]])->assertRedirect();
    expect(SubmissionFile::firstOrFail()->uploaded_by)->toBeNull();
});

test('tracking codes are random unique and independent of ids', function () {
    $service = ServiceType::factory()->create();
    $student = studentApplicant();
    $codes = [];
    for ($i = 0; $i < 25; $i++) {
        $codes[] = app(CreateSubmissionAction::class)->execute($service, ['title' => 'Uji'], [], $student, false)->tracking_code;
    }
    expect(array_unique($codes))->toHaveCount(25);
    foreach ($codes as $code) {
        expect($code)->toMatch('/^LPKA-'.now()->year.'-[A-F0-9]{24}$/');
    }
});

test('guest tracking requires code plus correct email or nim', function () {
    $submission = Submission::factory()->guest()->create(['status' => 'SUBMITTED']);
    $this->post(route('guest-submissions.track'), ['tracking_code' => $submission->tracking_code])->assertSessionHasErrors(['email', 'nim']);
    $this->post(route('guest-submissions.track'), ['tracking_code' => $submission->tracking_code, 'email' => 'wrong@example.test'])->assertSessionHasErrors('tracking_code');
    $this->post(route('guest-submissions.track'), ['tracking_code' => $submission->tracking_code, 'email' => strtoupper($submission->guest_email)])->assertOk()->assertSee('Menunggu pemeriksaan');
    $this->post(route('guest-submissions.track'), ['tracking_code' => $submission->tracking_code, 'nim' => $submission->guest_nim])->assertOk();
    $this->post(route('guest-submissions.track'), ['tracking_code' => (string) $submission->id, 'nim' => $submission->guest_nim])->assertSessionHasErrors('tracking_code');
});

test('guest lookup excludes authenticated submissions and has uniform failure', function () {
    $submission = Submission::factory()->create(['guest_email' => 'pemohon@example.test']);
    $response = $this->post(route('guest-submissions.track'), ['tracking_code' => $submission->tracking_code, 'email' => 'pemohon@example.test']);
    $response->assertSessionHasErrors(['tracking_code' => 'Pengajuan tidak ditemukan atau identitas verifikasi tidak sesuai.']);
    $this->post(route('guest-submissions.track'), ['tracking_code' => 'LPKA-2026-'.str_repeat('A', 24), 'email' => 'pemohon@example.test'])->assertSessionHasErrors(['tracking_code' => 'Pengajuan tidak ditemukan atau identitas verifikasi tidak sesuai.']);
});

test('public tracking exposes applicant comments but never internal content or file paths', function () {
    $submission = Submission::factory()->guest()->create(['title' => 'Judul pribadi', 'description' => 'Deskripsi pribadi']);
    SubmissionComment::factory()->create(['submission_id' => $submission->id, 'visibility' => 'APPLICANT', 'body' => 'Catatan pemohon']);
    SubmissionComment::factory()->create(['submission_id' => $submission->id, 'visibility' => 'INTERNAL', 'body' => 'Catatan internal rahasia']);
    $file = SubmissionFile::factory()->create(['submission_id' => $submission->id]);
    $this->post(route('guest-submissions.track'), ['tracking_code' => $submission->tracking_code, 'email' => $submission->guest_email])
        ->assertOk()->assertSee('Catatan pemohon')->assertDontSee('Catatan internal rahasia')->assertDontSee('Judul pribadi')->assertDontSee('Deskripsi pribadi')->assertDontSee($file->file_path)->assertDontSee($file->original_name);
    $this->get(route('submissions.files.download', $file))->assertRedirect(route('login'));
});

test('confidential tracking exposes only minimal status and confidentiality survives service changes', function () {
    $service = ServiceType::factory()->create(['is_confidential' => true, 'allow_guest' => true, 'name' => 'Konseling Rahasia']);
    configureWorkflow($service, 'kepala_bagian');
    $submission = app(CreateSubmissionAction::class)->execute($service, guestIdentity(), [], null, true);
    SubmissionComment::factory()->create(['submission_id' => $submission->id, 'body' => 'Catatan sensitif']);
    $service->update(['is_confidential' => false]);
    $this->post(route('guest-submissions.track'), ['tracking_code' => $submission->tracking_code, 'email' => $submission->guest_email])
        ->assertOk()->assertSee('Menunggu pemeriksaan')->assertDontSee('Konseling Rahasia')->assertDontSee('Catatan sensitif')->assertDontSee('Isi pribadi')->assertDontSee('Riwayat');
    expect($submission->fresh()->confidential())->toBeTrue();
});

test('guest submission and tracking rate limits are enforced', function () {
    $service = ServiceType::factory()->create(['allow_guest' => true]);
    configureWorkflow($service);
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('guest-submissions.store'), guestIdentity() + ['service_type_id' => $service->id])->assertRedirect();
    }
    $this->post(route('guest-submissions.store'), guestIdentity() + ['service_type_id' => $service->id])->assertStatus(429);
    for ($i = 0; $i < 10; $i++) {
        $this->post(route('guest-submissions.track'), ['tracking_code' => 'invalid'])->assertSessionHasErrors();
    }
    $this->post(route('guest-submissions.track'), ['tracking_code' => 'invalid'])->assertStatus(429);
});

test('invalid extension invalid actual mime and oversized files are rejected', function (string $kind) {
    $service = ServiceType::factory()->create();
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id, 'allowed_extensions' => ['pdf'], 'max_size_mb' => 1]);
    $file = match ($kind) {
        'extension' => pdfDocument('proposal.exe'),
        'mime' => UploadedFile::fake()->createWithContent('proposal.pdf', 'This is ordinary text masquerading as a PDF.'),
        'size' => UploadedFile::fake()->createWithContent('proposal.pdf', "%PDF-1.4\n".str_repeat('a', 1025 * 1024)),
    };
    $this->actingAs(studentApplicant())->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Tidak valid', 'intent' => 'submit', 'files' => [$requirement->id => $file]])->assertSessionHasErrors('files.'.$requirement->id);
    expect(Submission::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toBe([]);
})->with(['extension', 'mime', 'size']);

test('files from another service requirement are rejected', function () {
    $service = ServiceType::factory()->create();
    $other = ServiceRequirement::factory()->create();
    $this->actingAs(studentApplicant())->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Uji', 'intent' => 'draft', 'files' => [$other->id => pdfDocument()]])->assertSessionHasErrors('files.'.$other->id);
});

test('private documents retain metadata and download requires ownership', function () {
    $student = studentApplicant();
    $service = ServiceType::factory()->create();
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    $submission = app(CreateSubmissionAction::class)->execute($service, ['title' => 'Privat'], [$requirement->id => pdfDocument('nama-asli.pdf')], $student, false);
    $file = $submission->files()->firstOrFail();
    Storage::disk('submissions')->assertExists($file->file_path);
    expect($file->file_path)->toStartWith('submissions/'.$submission->id.'/'.$requirement->document_code.'/')
        ->and($file->stored_name)->not->toBe($file->original_name)->and($file->original_name)->toBe('nama-asli.pdf')
        ->and($file->mime_type)->toBe('application/pdf')->and($file->file_size)->toBeGreaterThan(0)
        ->and(config('filesystems.disks.submissions.serve'))->toBeFalse()->and(config('filesystems.disks.submissions.visibility'))->toBe('private');
    expect(file_exists(public_path($file->file_path)))->toBeFalse();
    $this->actingAs($student)->get(route('submissions.files.download', $file))->assertOk()->assertDownload('nama-asli.pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->actingAs(studentApplicant())->get(route('submissions.files.download', $file))->assertForbidden();
});

test('file versioning preserves every previous copy and only latest remains current', function () {
    $student = studentApplicant();
    $service = ServiceType::factory()->create();
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    configureWorkflow($service);
    $submission = app(CreateSubmissionAction::class)->execute($service, ['title' => 'Versi'], [$requirement->id => pdfDocument('v1.pdf')], $student, false);
    $this->actingAs($student);
    foreach ([2, 3] as $version) {
        $this->post(route('submissions.files.store', $submission), ['service_requirement_id' => $requirement->id, 'file' => pdfDocument('v'.$version.'.pdf')])->assertRedirect();
    }
    $files = $submission->files()->reorder()->orderBy('version')->get();
    expect($files->pluck('version')->all())->toBe([1, 2, 3])->and($files->pluck('is_current')->all())->toBe([false, false, true])
        ->and($files->pluck('file_path')->unique())->toHaveCount(3)->and($submission->histories()->where('action', 'FILE_UPLOADED')->count())->toBe(3);
    foreach ($files as $file) {
        Storage::disk('submissions')->assertExists($file->file_path);
        $this->get(route('submissions.files.download', $file))->assertOk();
    }
    $this->post(route('submissions.submit', $submission))->assertRedirect();
    expect($submission->fresh()->status)->toBe('SUBMITTED');
    $this->post(route('submissions.files.store', $submission), ['service_requirement_id' => $requirement->id, 'file' => pdfDocument()])->assertForbidden();
    $this->post(route('submissions.submit', $submission))->assertForbidden();
});

test('failed replacement preserves current version and files', function () {
    $student = studentApplicant();
    $service = ServiceType::factory()->create();
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    $submission = app(CreateSubmissionAction::class)->execute($service, ['title' => 'Uji'], [$requirement->id => pdfDocument()], $student, false);
    $this->actingAs($student)->post(route('submissions.files.store', $submission), ['service_requirement_id' => $requirement->id, 'file' => UploadedFile::fake()->createWithContent('bad.pdf', 'not a pdf')])->assertSessionHasErrors('files.'.$requirement->id);
    expect($submission->files()->count())->toBe(1)->and($submission->files()->firstOrFail()->is_current)->toBeTrue()->and(Storage::disk('submissions')->allFiles())->toHaveCount(1);
});

test('database rejects multiple current versions of one requirement', function () {
    $file = SubmissionFile::factory()->create();
    expect(fn () => SubmissionFile::factory()->create(['submission_id' => $file->submission_id, 'service_requirement_id' => $file->service_requirement_id, 'version' => 2]))->toThrow(QueryException::class);
});

test('internal comments are protected in student detail and cannot be created by students', function () {
    $student = studentApplicant();
    $submission = Submission::factory()->create(['user_id' => $student->id]);
    $comment = SubmissionComment::factory()->create(['submission_id' => $submission->id, 'visibility' => 'INTERNAL', 'body' => 'INTERNAL SECRET']);
    $this->actingAs($student)->get(route('submissions.show', $submission))->assertOk()->assertDontSee('INTERNAL SECRET');
    expect(Gate::forUser($student)->allows('view', $comment))->toBeFalse();
    $this->post(route('submissions.comments.store', $submission), ['visibility' => 'INTERNAL', 'body' => 'Pemalsuan'])->assertForbidden();
    $this->post(route('submissions.comments.store', $submission), ['visibility' => 'APPLICANT', 'body' => 'Catatan mahasiswa'])->assertRedirect();
    $this->get(route('submissions.show', $submission))->assertSee('Catatan mahasiswa');
});

test('division isolation applies to submissions files and internal comments', function () {
    $submission = Submission::factory()->create();
    $file = SubmissionFile::factory()->create(['submission_id' => $submission->id]);
    $ownHead = User::factory()->create(['division_id' => $submission->division_id])->assignRole('kepala_bagian');
    $otherHead = User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole('kepala_bagian');
    $this->actingAs($ownHead)->get(route('submissions.show', $submission))->assertOk();
    $this->post(route('submissions.comments.store', $submission), ['visibility' => 'INTERNAL', 'body' => 'Catatan bagian'])->assertRedirect();
    $this->get(route('submissions.show', $submission))->assertSee('Catatan bagian');
    $this->actingAs($otherHead)->get(route('submissions.show', $submission))->assertForbidden();
    $this->get(route('submissions.files.download', $file))->assertForbidden();
    $this->post(route('submissions.comments.store', $submission), ['visibility' => 'APPLICANT', 'body' => 'Tidak sah'])->assertForbidden();
});

test('confidential content is limited to owner and responsible head', function () {
    $student = studentApplicant();
    $service = ServiceType::factory()->create(['is_confidential' => true]);
    $submission = Submission::factory()->create(['service_type_id' => $service->id, 'user_id' => $student->id]);
    $this->actingAs($student)->get(route('submissions.show', $submission))->assertOk();
    $head = User::factory()->create(['division_id' => $submission->division_id])->assignRole('kepala_bagian');
    $this->actingAs($head)->get(route('submissions.show', $submission))->assertOk();
    foreach (['super_admin', 'kepala_lpka'] as $role) {
        $this->actingAs(User::factory()->create()->assignRole($role))->get(route('submissions.show', $submission))->assertForbidden();
    }
});

test('ordinary internal read access preserves super admin and head lpka authorization', function (string $role) {
    $submission = Submission::factory()->create();
    $user = User::factory()->create()->assignRole($role);
    $this->actingAs($user)->get(route('submissions.show', $submission))->assertOk();
    $this->post(route('submissions.comments.store', $submission), ['visibility' => 'INTERNAL', 'body' => 'Catatan internal'])->assertRedirect();
})->with(['super_admin', 'kepala_lpka']);

test('historical division ownership survives service reassignment', function () {
    $service = ServiceType::factory()->create();
    $student = studentApplicant();
    configureWorkflow($service);
    $submission = app(CreateSubmissionAction::class)->execute($service, ['title' => 'Snapshot'], [], $student, true);
    $originalDivision = $submission->division_id;
    $service->update(['division_id' => Division::factory()->create()->id]);
    expect($submission->fresh()->division_id)->toBe($originalDivision);
});

test('history is append only and referenced requirements cannot be deleted', function () {
    $history = SubmissionHistory::factory()->create();
    expect(fn () => $history->update(['notes' => 'Diubah']))->toThrow(LogicException::class);
    expect(fn () => $history->delete())->toThrow(LogicException::class);
    $file = SubmissionFile::factory()->create();
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->delete(route('services.requirements.destroy', [$file->submission->serviceType, $file->service_requirement_id]))->assertForbidden();
});

test('phase four adds approval, revision, and notification tables to the phase three schema', function () {
    foreach (['submissions', 'submission_files', 'submission_histories', 'submission_comments'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }
    expect(Schema::hasTable('submission_approvals'))->toBeTrue()
        ->and(Schema::hasTable('submission_revision_requirements'))->toBeTrue()
        ->and(Schema::hasTable('notifications'))->toBeTrue();
});

test('creation rollback cleans new private objects without partial records', function () {
    $student = studentApplicant();
    $service = ServiceType::factory()->create();
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    $this->mock(SubmitSubmissionAction::class, function ($mock) {
        $mock->shouldReceive('execute')->once()->andThrow(new RuntimeException('Simulated final transaction failure'));
    });
    expect(fn () => app(CreateSubmissionAction::class)->execute($service, ['title' => 'Rollback'], [$requirement->id => pdfDocument()], $student, true))->toThrow(RuntimeException::class, 'Simulated final transaction failure');
    expect(Submission::count())->toBe(0)->and(SubmissionFile::count())->toBe(0)->and(SubmissionHistory::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toBe([]);
});
