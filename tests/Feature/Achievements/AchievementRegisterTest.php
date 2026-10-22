<?php

use App\Actions\Achievements\SaveAchievementAction;
use App\Actions\Achievements\SaveAchievementOptionAction;
use App\Models\Achievement;
use App\Models\AchievementOption;
use App\Models\Division;
use App\Models\ServiceType;
use App\Models\User;
use App\Services\Achievements\AchievementQuery;
use App\Services\Audit\AuditRecorder;
use Database\Seeders\AchievementOptionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/../../Support/AchievementFixtures.php';

beforeEach(function () {
    $this->seed(AchievementOptionSeeder::class);
    Storage::fake('submissions');
});

it('records student achievements immediately as pending and renders all four form stages and own list', function () {
    $student = achievementActor('mahasiswa');
    $this->actingAs($student)->get(route('achievements.create'))->assertOk()->assertSee('Data Prestasi')->assertSee('Bukti Pendukung')->assertSee('Dosen &amp; Konfirmasi', false);
    $data = achievementPayload($student);
    $this->post(route('achievements.store'), [...$data, 'status' => 'VERIFIED', 'verified_by' => $student->id])->assertRedirect();
    $record = Achievement::sole();
    expect($record->status)->toBe('PENDING')->and($record->owner_id)->toBe($student->id)->and($record->source)->toBe('STUDENT')->and($record->verifications()->count())->toBe(0);
    $this->get(route('achievements.index'))->assertOk()->assertSee($data['competition'])->assertSee('Belum Diverifikasi');
    $this->get(route('achievements.index', ['tab' => 'analytics']))->assertOk()->assertSee('Komposisi kategori')->assertSee('Tren tahunan');
    expect(app(AchievementQuery::class)->statistics($student, [])['totals']['total'])->toBe(1);
});

it('allows historical admin entry without creating an account and never verifies it automatically', function () {
    $admin = achievementActor('super_admin');
    $before = User::count();
    $record = achievementSave($admin);
    expect($record->owner_id)->toBeNull()->and($record->year)->toBe(2024)->and($record->status)->toBe('PENDING')->and(User::count())->toBe($before);
    $this->actingAs($admin)->get(route('achievements.show', $record))->assertOk()->assertSee('Tambah Prestasi Lagi')->assertSee('Belum ditautkan ke akun');
    $this->get(route('dashboard'))->assertOk()->assertSee(route('achievements.create'), false);
});

it('links an explicitly confirmed active verified student only when participant NIM matches', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $data = [...achievementPayload($student), 'owner_id' => $student->id];
    expect(fn () => achievementSave($admin, $data))->toThrow(ValidationException::class);
    $record = achievementSave($admin, [...$data, 'confirm_owner' => '1']);
    expect($record->owner_id)->toBe($student->id);
    $this->actingAs($student)->get(route('achievements.show', $record))->assertOk();
    $this->actingAs($admin)->getJson(route('achievements.students', ['q' => $student->nim]))->assertOk()->assertJsonPath('students.0.id', $student->id);
    $bad = achievementPayload();
    $bad['owner_id'] = $student->id;
    $bad['confirm_owner'] = 1;
    expect(fn () => achievementSave($admin, $bad))->toThrow(ValidationException::class);
});

it('requires a certificate URL or valid upload and rejects unsafe URLs or missing profile NIM', function () {
    $student = achievementActor('mahasiswa');
    $data = achievementPayload($student);
    $this->actingAs($student)->post(route('achievements.store'), [...$data, 'certificate_url' => ''])->assertSessionHasErrors('certificate_file');
    $this->post(route('achievements.store'), [...$data, 'certificate_url' => 'javascript:alert(1)'])->assertSessionHasErrors('certificate_url');
    $student->forceFill(['nim' => null])->save();
    expect(fn () => achievementSave($student, $data))->toThrow(ValidationException::class);
    expect(Achievement::count())->toBe(0);
});

it('allows owner edits before verification and locks every edit route and direct action after PMB verification', function () {
    $student = achievementActor('mahasiswa');
    $pmb = achievementActor('kepala_bagian');
    $record = achievementSave($student);
    $data = [...achievementPayload($student), 'entry_token' => $record->entry_token, 'revision' => 1, 'competition' => 'Judul diperbaiki'];
    $this->actingAs($student)->put(route('achievements.update', $record), $data)->assertRedirect();
    $record->refresh();
    expect($record->revision)->toBe(2)->and($record->competition)->toBe('Judul diperbaiki');
    $record = achievementTransition($record, $pmb, 'verify');
    expect($record->status)->toBe('VERIFIED')->and($record->getAttribute('verified_by'))->toBe($pmb->id)->and($record->verifications()->count())->toBe(1);
    $this->get(route('achievements.edit', $record))->assertForbidden();
    $this->put(route('achievements.update', $record), [...$data, 'revision' => 2])->assertForbidden();
    expect(fn () => app(SaveAchievementAction::class)->execute($student, $data, $record))->toThrow(AuthorizationException::class);
    $this->get(route('achievements.show', $record))->assertOk()->assertDontSee('>Edit data<', false);
});

it('keeps correction snapshots and both verification rounds while reporting state is independent and audited', function () {
    $student = achievementActor('mahasiswa');
    $admin = achievementActor('super_admin');
    $pmb = achievementActor('kepala_bagian');
    $record = achievementTransition(achievementSave($student), $pmb, 'verify');
    $record = achievementTransition($record, $admin, 'report', ['is_reported' => 1]);
    expect($record->is_reported)->toBeTrue()->and($record->status)->toBe('VERIFIED');
    $historyCount = $record->histories()->count();
    achievementTransition($record, $admin, 'report', ['is_reported' => 1]);
    expect($record->histories()->count())->toBe($historyCount);
    $this->actingAs($admin)->post(route('achievements.transition', [$record, 'reopen']), ['revision' => $record->revision, 'confirmed' => 1])->assertSessionHasErrors('reason');
    $record = achievementTransition($record, $admin, 'reopen');
    expect($record->status)->toBe('PENDING')->and($record->is_reported)->toBeFalse()->and($record->verifications()->count())->toBe(1);
    $data = [...achievementPayload($student), 'entry_token' => $record->entry_token, 'revision' => $record->revision, 'competition' => 'Data hasil koreksi'];
    $record = app(SaveAchievementAction::class)->execute($student, $data, $record);
    $record = achievementTransition($record, $pmb, 'verify');
    expect($record->verifications()->count())->toBe(2)->and($record->histories()->where('event', 'BEFORE_CORRECTION')->first()->snapshot['competition'])->toBe('Kompetisi Riset Mahasiswa');
});

it('denies verification to students admins heads and foreign division heads', function (string $role, string $division) {
    $record = achievementSave(achievementActor('mahasiswa'));
    $actor = achievementActor($role, $division);
    $this->actingAs($actor)->post(route('achievements.transition', [$record, 'verify']), ['revision' => 1, 'confirmed' => 1])->assertForbidden();
    expect($record->fresh()->status)->toBe('PENDING');
})->with([['mahasiswa', 'PMB'], ['super_admin', 'PMB'], ['kepala_lpka', 'PMB'], ['kepala_bagian', 'KWI'], ['kepala_bagian', 'KAL']]);

it('isolates students by explicit ownership including team members and unlinked matching NIMs', function () {
    $student = achievementActor('mahasiswa');
    $other = achievementActor('mahasiswa');
    $admin = achievementActor('super_admin');
    $record = achievementSave($student);
    $unlinked = achievementSave($admin, achievementPayload($other));
    $this->actingAs($other)->get(route('achievements.show', $record))->assertForbidden();
    $this->get(route('achievements.edit', $record))->assertForbidden();
    $this->get(route('achievements.show', $unlinked))->assertForbidden();
    expect(app(AchievementQuery::class)->statistics($other, [])['totals']['total'])->toBe(0);
    $this->getJson(route('achievements.students', ['q' => $student->nim]))->assertForbidden();
    $this->get(route('achievements.export'))->assertForbidden();
});

it('counts a group once and counts normalized NIMs once globally and per level with real filter equivalence', function () {
    $admin = achievementActor('super_admin');
    $pmb = achievementActor('kepala_bagian');
    $first = achievementSave($admin);
    $group = achievementPayload();
    $group['participation_id'] = AchievementOption::where('code', 'GROUP')->value('id');
    $group['participants'][] = ['nim' => ' nim002 ', 'name' => 'Anggota Dua', 'study_program' => 'Manajemen'];
    $second = achievementTransition(achievementSave($admin, $group), $pmb, 'verify');
    $third = achievementPayload();
    $third['year'] = 2023;
    $third['level_id'] = AchievementOption::where('code', 'INTERNATIONAL')->value('id');
    achievementSave($admin, $third);
    $stats = app(AchievementQuery::class)->statistics($admin, []);
    expect($stats['totals'])->toMatchArray(['total' => 3, 'pending' => 2, 'verified' => 1, 'students' => 2, 'group' => 1, 'individual' => 2]);
    expect(collect($stats['levels'])->firstWhere('classification', 'NATIONAL'))->toMatchArray(['total' => 2, 'students' => 2]);
    foreach ([['year' => 2024], ['status' => 'VERIFIED'], ['study_program' => 'Manajemen'], ['q' => 'NIM002'], ['level_id' => $second->getAttribute('level_id'), 'category_id' => $second->getAttribute('category_id')]] as $filters) {
        expect(app(AchievementQuery::class)->statistics($admin, $filters)['totals']['total'])->toBe(app(AchievementQuery::class)->records($admin, $filters)->count());
    }
    expect(app(AchievementQuery::class)->statistics($admin, ['study_program' => 'Manajemen'])['totals']['students'])->toBe(1);
    $this->actingAs($admin)->getJson(route('achievements.index', ['tab' => 'analytics', 'status' => 'VERIFIED']))->assertOk()->assertJsonStructure(['html']);
});

it('rejects duplicate NIMs after normalization and invalid individual or group cardinality', function () {
    $admin = achievementActor('super_admin');
    $data = achievementPayload();
    $data['participation_id'] = AchievementOption::where('code', 'GROUP')->value('id');
    $data['participants'][] = ['nim' => ' nim001 ', 'name' => 'Duplikat', 'study_program' => 'Informatika'];
    expect(fn () => achievementSave($admin, $data))->toThrow(ValidationException::class);
    $data['participants'] = [achievementPayload()['participants'][0]];
    expect(fn () => achievementSave($admin, $data))->toThrow(ValidationException::class);
    expect(Achievement::count())->toBe(0);
});

it('keeps private evidence versions and rejects foreign access unsafe MIME and byte tampering', function () {
    $student = achievementActor('mahasiswa');
    $other = achievementActor('mahasiswa');
    $data = achievementPayload($student);
    $data['certificate_url'] = null;
    $data['certificate_file'] = UploadedFile::fake()->createWithContent('sertifikat.pdf', "%PDF-1.4\ncertificate test\n%%EOF");
    $record = achievementSave($student, $data);
    $old = $record->files()->sole();
    Storage::disk('submissions')->assertExists($old->file_path);
    $this->actingAs($other)->get(route('achievements.file', $old))->assertForbidden();
    $this->actingAs($student)->get(route('achievements.file', $old))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $data['revision'] = $record->revision;
    $data['certificate_file'] = UploadedFile::fake()->createWithContent('sertifikat.pdf', "%PDF-1.4\nreplacement\n%%EOF");
    $record = app(SaveAchievementAction::class)->execute($student, $data, $record);
    expect($record->files()->count())->toBe(2)->and($record->files()->where('is_current', true)->count())->toBe(1)->and($old->fresh()->is_current)->toBeFalse();
    Storage::disk('submissions')->assertExists($old->file_path);
    $bad = [...$data, 'revision' => $record->revision, 'certificate_file' => UploadedFile::fake()->createWithContent('bad.pdf', '<?php echo 1;')];
    expect(fn () => app(SaveAchievementAction::class)->execute($student, $bad, $record))->toThrow(ValidationException::class);
    $current = $record->files()->where('is_current', true)->sole();
    Storage::disk('submissions')->put($current->file_path, str_repeat('x', $current->file_size));
    $this->get(route('achievements.file', $current))->assertNotFound();
});

it('retains adviser evidence and the historical student and adviser values on edits', function () {
    $admin = achievementActor('super_admin');
    $data = achievementPayload();
    $data['advisers'] = [['key' => (string) Str::uuid(), 'name' => 'Dosen Pendamping', 'identifier' => '123', 'file' => UploadedFile::fake()->createWithContent('tugas.pdf', "%PDF-1.4\nassignment\n%%EOF")]];
    $record = achievementSave($admin, $data);
    $file = $record->files()->sole();
    $data['advisers'] = [];
    $data['revision'] = 1;
    $data['participants'][0]['name'] = 'Nama dibetulkan';
    $record = app(SaveAchievementAction::class)->execute($admin, $data, $record);
    expect($record->advisers()->count())->toBe(0)->and($record->histories()->where('event', 'BEFORE_EDIT')->sole()->snapshot['advisers'][0]['name'])->toBe('Dosen Pendamping');
    Storage::disk('submissions')->assertExists($file->file_path);
});

it('rolls back metadata history and new bytes when auditing fails without losing prior evidence', function () {
    $student = achievementActor('mahasiswa');
    $data = achievementPayload($student);
    $data['certificate_file'] = UploadedFile::fake()->createWithContent('old.pdf', "%PDF-1.4\nold\n%%EOF");
    $record = achievementSave($student, $data);
    $old = $record->files()->sole();
    $realAudit = new AuditRecorder;
    $calls = 0;
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andReturnUsing(function (...$arguments) use (&$calls, $realAudit) {
        if (++$calls === 2) {
            throw new RuntimeException('audit failure');
        }

        return $realAudit->record(...$arguments);
    });
    $data['revision'] = 1;
    $data['competition'] = 'Rolled back';
    $data['certificate_file'] = UploadedFile::fake()->createWithContent('new.pdf', "%PDF-1.4\nnew\n%%EOF");
    expect(fn () => app(SaveAchievementAction::class)->execute($student, $data, $record))->toThrow(RuntimeException::class);
    expect($record->fresh()->competition)->toBe('Kompetisi Riset Mahasiswa')->and($old->fresh()->is_current)->toBeTrue();
    expect(Storage::disk('submissions')->allFiles())->toBe([$old->file_path]);
});

it('archives with a reason without deleting evidence and restores the record safely', function () {
    $admin = achievementActor('super_admin');
    $record = achievementSave($admin);
    $record = achievementTransition($record, $admin, 'archive');
    expect($record->archived_at)->not->toBeNull()->and(app(AchievementQuery::class)->statistics($admin, [])['totals']['total'])->toBe(0);
    expect(app(AchievementQuery::class)->statistics($admin, ['archived' => '1'])['totals']['total'])->toBe(1);
    $record = achievementTransition($record, $admin, 'restore');
    expect($record->archived_at)->toBeNull()->and($record->histories()->count())->toBe(3);
    expect(fn () => $record->delete())->toThrow(LogicException::class);
    expect(fn () => $record->histories()->first()->delete())->toThrow(LogicException::class);
});

it('supports head read-only analytics and denies inactive unverified mixed and foreign actors', function () {
    $head = achievementActor('kepala_lpka');
    $student = achievementActor('mahasiswa');
    $record = achievementSave($student);
    $this->actingAs($head)->get(route('achievements.index'))->assertOk()->assertSee('Tren tahunan');
    $this->get(route('achievements.show', $record))->assertOk();
    $this->get(route('achievements.create'))->assertForbidden();
    $head->forceFill(['is_active' => false])->save();
    $this->get(route('achievements.index'))->assertForbidden();
    $mixed = achievementActor('super_admin');
    $mixed->assignRole('mahasiswa');
    $this->actingAs($mixed)->get(route('achievements.index'))->assertForbidden();
    $kwi = achievementActor('kepala_bagian', 'KWI');
    $this->actingAs($kwi)->get(route('achievements.index'))->assertForbidden();
    $this->actingAs($student)->get(route('achievements.index', ['tab' => 'masters']))->assertForbidden();
    $this->actingAs(User::factory()->unverified()->create())->get(route('achievements.index'))->assertRedirect(route('verification.notice'));
});

it('exports a real XLSX of all matching verified records by default with literal spreadsheet text', function () {
    $admin = achievementActor('super_admin');
    $pmb = achievementActor('kepala_bagian');
    $record = achievementSave($admin, [...achievementPayload(), 'competition' => '=HYPERLINK("bad") & <test>']);
    achievementTransition($record, $pmb, 'verify');
    achievementSave($admin, [...achievementPayload(), 'competition' => 'Pending not official']);
    $this->actingAs($admin)->get(route('achievements.index', ['tab' => 'recap']))->assertOk()->assertDontSee('Pending not official')->assertSee('Salin NIM');
    $response = $this->get(route('achievements.export'))->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $path = $response->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
    expect($xml)->toContain('inlineStr', '=HYPERLINK', '&amp;', '&lt;test&gt;')->not->toContain('<f>', 'Pending not official');
    expect(simplexml_load_string($xml))->not->toBeFalse();
    $zip->close();
    unlink($path);
    $this->get(route('achievements.export', ['status' => '']))->assertOk();
});

it('edits masters safely preserves seeder edits and prevents classification reassignment', function () {
    $admin = achievementActor('super_admin');
    $option = AchievementOption::where('code', 'STEM')->sole();
    app(SaveAchievementOptionAction::class)->execute($admin, ['name' => 'Riset STEM Institusi', 'sort_order' => 9, 'is_active' => 0, 'classification' => 'SPORT'], $option);
    $this->seed(AchievementOptionSeeder::class);
    expect($option->fresh()->name)->toBe('Riset STEM Institusi')->and($option->fresh()->classification)->toBe('STEM')->and($option->fresh()->is_active)->toBeFalse();
    $this->actingAs($admin)->get(route('achievements.index', ['tab' => 'masters']))->assertOk();
    $student = achievementActor('mahasiswa');
    $data = achievementPayload($student);
    expect(fn () => achievementSave($student, $data))->toThrow(ValidationException::class);
});

it('makes retries idempotent and rejects stale edits without duplicating records', function () {
    $admin = achievementActor('super_admin');
    $data = achievementPayload();
    $record = achievementSave($admin, $data);
    $again = achievementSave($admin, $data);
    expect($again->id)->toBe($record->id)->and(Achievement::count())->toBe(1);
    expect(achievementSave($admin, [...$data, 'entry_token' => strtoupper($data['entry_token'])])->id)->toBe($record->id);
    $data['revision'] = 1;
    app(SaveAchievementAction::class)->execute($admin, $data, $record);
    expect(fn () => app(SaveAchievementAction::class)->execute($admin, $data, $record))->toThrow(ValidationException::class);
});

it('preserves the external PREST URL and old service fields when enabling internal achievement navigation', function () {
    $admin = achievementActor('super_admin');
    $service = ServiceType::factory()->create(['code' => 'PREST', 'division_id' => Division::where('code', 'PMB')->value('id'), 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://docs.google.com/forms/d/e/old/viewform']);
    $this->artisan('lpka:achievements-setup', ['--actor' => $admin->id])->assertSuccessful();
    $this->artisan('lpka:achievements-setup', ['--actor' => $admin->id])->assertSuccessful();
    $service->refresh();
    expect($service->external_url)->toBe('https://docs.google.com/forms/d/e/old/viewform')->and($service->usesAchievementRegister())->toBeTrue();
    $this->get(route('public.service', $service->slug))->assertOk()->assertSee(route('achievements.create'), false)->assertSee('Pantau verifikasi PMB');
    $this->actingAs($admin)->get(route('achievements.create'))->assertOk();
});
