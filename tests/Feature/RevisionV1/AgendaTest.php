<?php

use App\Actions\Agendas\DeleteAgendaAction;
use App\Actions\Agendas\PublishAgendaAttachmentAction;
use App\Actions\Agendas\SaveAgendaAction;
use App\Enums\AgendaCategory;
use App\Enums\AgendaVisibility;
use App\Models\Agenda;
use App\Models\AgendaFileVersion;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use App\Services\Agendas\AgendaCalendarQuery;
use App\Services\Audit\AuditRecorder;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('agenda_attachments');
    $this->travelTo(CarbonImmutable::parse('2026-10-08 08:00', 'Asia/Jakarta'));
});

function r4Payload(array $extra = []): array
{
    return array_replace(['title' => 'Agenda uji resmi', 'category' => 'RAPAT', 'start_date' => '2026-10-08', 'start_time' => '09:00', 'end_date' => '2026-10-08', 'end_time' => '10:00', 'visibility' => 'INTERNAL', 'is_active' => true, 'division_id' => null, 'location' => 'Ruang LPKA', 'description' => 'Informasi kegiatan'], $extra);
}
function r4Pdf(string $name = 'agenda.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
}
function r4Agenda(string $start = '2026-10-08 09:00', ?string $end = null, array $extra = []): Agenda
{
    return Agenda::factory()->create(array_replace(['start_at' => CarbonImmutable::parse($start, 'Asia/Jakarta')->utc(), 'end_at' => $end ? CarbonImmutable::parse($end, 'Asia/Jakarta')->utc() : null, 'is_active' => true, 'visibility' => 'PUBLIC'], $extra));
}
function r4Upload(Agenda $agenda, User $admin, string $name = 'agenda.pdf'): AgendaFileVersion
{
    return app(SaveAgendaAction::class)->execute($agenda, $admin, ['file' => r4Pdf($name)])->currentFile;
}

test('R4 defaults are inactive internal and unpublished at model and database levels', function () {
    $agenda = Agenda::factory()->create();
    expect($agenda->visibility)->toBe(AgendaVisibility::INTERNAL)->and($agenda->is_active)->toBeFalse()->and($agenda->attachment_is_public)->toBeFalse();
    $id = DB::table('agendas')->insertGetId(['title' => 'Default SQL', 'category' => 'LAINNYA', 'start_at' => '2026-10-08 02:00:00']);
    $row = Agenda::findOrFail($id);
    expect($row->visibility)->toBe(AgendaVisibility::INTERNAL)->and($row->is_active)->toBeFalse()->and($row->attachment_is_public)->toBeFalse()->and(AgendaCategory::cases())->toHaveCount(8);
});

test('Super Admin can create edit list and deactivate without changing unrelated records', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $division = Division::factory()->create();
    $historical = DB::table('submissions')->get()->toJson();
    $this->actingAs($admin)->get(route('agendas.create'))->assertOk()->assertSee('WIB');
    $this->post(route('agendas.store'), r4Payload(['division_id' => $division->id]))->assertSessionHasNoErrors()->assertRedirect();
    $agenda = Agenda::firstOrFail();
    expect($agenda->start_at->format('Y-m-d H:i:s'))->toBe('2026-10-08 02:00:00')->and($agenda->getAttribute('created_by'))->toBe($admin->id)->and($agenda->getAttribute('updated_by'))->toBe($admin->id);
    $this->get(route('agendas.index'))->assertOk()->assertSee($agenda->title);
    $this->get(route('agendas.show', $agenda))->assertOk()->assertSee('08/10/2026 09:00');
    $this->get(route('agendas.edit', $agenda))->assertOk()->assertSee('value="09:00"', false);
    $this->put(route('agendas.update', $agenda), r4Payload(['title' => 'Judul baru', 'visibility' => 'PUBLIC', 'is_active' => false]))->assertSessionHasNoErrors();
    expect($agenda->fresh()->title)->toBe('Judul baru')->and($agenda->fresh()->is_active)->toBeFalse()->and(DB::table('submissions')->get()->toJson())->toBe($historical);
    expect(AuditLog::where('subject_type', 'Agenda')->pluck('event')->all())->toContain('AGENDA_CREATED', 'AGENDA_UPDATED', 'AGENDA_VISIBILITY_CHANGED', 'AGENDA_STATE_CHANGED');
});

test('omitted publication fields use safe defaults on creation and retain state on update', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $data = r4Payload();
    unset($data['visibility'], $data['is_active']);
    $this->actingAs($admin)->post(route('agendas.store'), $data)->assertSessionHasNoErrors();
    $agenda = Agenda::firstOrFail();
    expect($agenda->is_active)->toBeFalse()->and($agenda->visibility)->toBe(AgendaVisibility::INTERNAL);
    $agenda->update(['is_active' => true, 'visibility' => 'PUBLIC']);
    $this->put(route('agendas.update', $agenda), $data)->assertSessionHasNoErrors();
    expect($agenda->fresh()->isPublished())->toBeTrue();
});

test('invalid agenda metadata is rejected by HTTP and direct Action', function (array $extra, string $field) {
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->postJson(route('agendas.store'), r4Payload($extra))->assertUnprocessable()->assertJsonValidationErrors($field);
    expect(fn () => app(SaveAgendaAction::class)->execute(null, $admin, r4Payload($extra)))->toThrow(ValidationException::class);
    expect(Agenda::count())->toBe(0);
})->with([
    [['title' => ''], 'title'], [['category' => 'UNKNOWN'], 'category'], [['visibility' => 'SECRET'], 'visibility'], [['start_date' => '2026-02-29'], 'start_date'], [['start_time' => '25:00'], 'start_time'], [['end_date' => '2026-10-07'], 'end_date'], [['end_time' => null], 'end_time'], [['end_date' => null], 'end_date'], [['division_id' => 999999], 'division_id'], [['is_active' => 'yes'], 'is_active'], [['description' => str_repeat('x', 50001)], 'description'], [['location' => str_repeat('x', 256)], 'location'], [['start_date' => '2101-01-01'], 'start_date'],
]);

test('server-owned or future correspondence fields cannot be submitted', function (string $field) {
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->postJson(route('agendas.store'), r4Payload([$field => '1']))->assertUnprocessable()->assertJsonValidationErrors($field);
    expect(Agenda::count())->toBe(0);
})->with(['attachment_is_public', 'created_by', 'updated_by', 'uploaded_by', 'file_path', 'version', 'source_submission_id', 'start_at', 'id']);

test('leap day WIB input is stored UTC and descriptions are escaped', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $data = r4Payload(['start_date' => '2028-02-29', 'start_time' => '00:15', 'end_date' => null, 'end_time' => null, 'visibility' => 'PUBLIC', 'description' => '<script>alert(1)</script>']);
    $agenda = app(SaveAgendaAction::class)->execute(null, $admin, $data);
    expect($agenda->start_at->format('Y-m-d H:i:s'))->toBe('2028-02-28 17:15:00')->and($agenda->end_at)->toBeNull();
    $this->get(route('public.agenda', $agenda))->assertOk()->assertSee('29/02/2028 00:15')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
});

test('guest and student public access excludes internal inactive or deleted agenda', function (bool $student) {
    $public = r4Agenda(extra: ['title' => 'Publik boleh']);
    $internal = r4Agenda(extra: ['title' => 'Rapat tertutup', 'visibility' => 'INTERNAL']);
    $inactive = r4Agenda(extra: ['title' => 'Draf tersembunyi', 'is_active' => false]);
    $deleted = r4Agenda(extra: ['title' => 'Sudah dihapus', 'is_active' => false]);
    $deleted->delete();
    if ($student) {
        $this->actingAs(User::factory()->create()->assignRole('mahasiswa'));
    }
    $this->get(route('public.agendas'))->assertOk()->assertSee('Publik boleh')->assertDontSee('Rapat tertutup')->assertDontSee('Draf tersembunyi')->assertDontSee('Sudah dihapus');
    $this->get(route('public.agenda', $public))->assertOk();
    foreach ([$internal, $inactive, $deleted] as $agenda) {
        $this->get(route('public.agenda', $agenda))->assertNotFound();
    }
    $student ? $this->get(route('agendas.index'))->assertForbidden() : $this->get(route('agendas.index'))->assertRedirect(route('login'));
})->with([false, true]);

test('students and heads cannot mutate foreign scope or publish through management permission alone', function (string $role) {
    $division = Division::factory()->create();
    $user = User::factory()->create(['division_id' => $division->id])->assignRole($role)->givePermissionTo('manage-settings');
    $agenda = r4Agenda(extra: ['division_id' => Division::factory()->create()->id, 'visibility' => 'INTERNAL']);
    $this->actingAs($user);
    foreach (['agendas.create', 'agendas.edit'] as $name) {
        if ($name === 'agendas.create' && $role !== 'mahasiswa') {
            $this->get(route($name, $agenda))->assertOk();
        } else {
            $this->get(route($name, $agenda))->assertForbidden();
        }
    }
    $this->post(route('agendas.store'), r4Payload(['division_id' => $agenda->division_id]))->assertForbidden();
    $this->put(route('agendas.update', $agenda), r4Payload())->assertForbidden();
    $this->post(route('agendas.files.store', $agenda), ['file' => r4Pdf()])->assertForbidden();
    $this->put(route('agendas.attachment.publish', $agenda), ['current_file_id' => 1, 'attachment_is_public' => true])->assertForbidden();
    $this->delete(route('agendas.destroy', $agenda))->assertForbidden();
    expect(fn () => app(SaveAgendaAction::class)->execute($agenda, $user, ['file' => r4Pdf()]))->toThrow(AuthorizationException::class);
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('division heads see own drafts and active own internal agendas and public events', function () {
    $own = Division::factory()->create();
    $foreign = Division::factory()->create();
    $user = User::factory()->create(['division_id' => $own->id])->assignRole('kepala_bagian');
    $mine = r4Agenda(extra: ['title' => 'Internal milik bagian', 'visibility' => 'INTERNAL', 'division_id' => $own->id]);
    $other = r4Agenda(extra: ['title' => 'Internal bagian lain', 'visibility' => 'INTERNAL', 'division_id' => $foreign->id]);
    $institution = r4Agenda(extra: ['title' => 'Internal lembaga', 'visibility' => 'INTERNAL']);
    $inactive = r4Agenda(extra: ['title' => 'Internal nonaktif', 'visibility' => 'INTERNAL', 'division_id' => $own->id, 'is_active' => false]);
    r4Agenda(extra: ['title' => 'Publik bagian lain', 'division_id' => $foreign->id]);
    $this->actingAs($user)->get(route('agendas.index'))->assertOk()->assertSee($mine->title)->assertSee('Publik bagian lain')->assertDontSee($other->title)->assertDontSee($institution->title)->assertSee($inactive->title);
    $this->get(route('agendas.show', $mine))->assertOk();
    $this->get(route('agendas.show', $inactive))->assertOk();
    foreach ([$other, $institution] as $agenda) {
        $this->get(route('agendas.show', $agenda))->assertForbidden();
    }
    $this->getJson(route('agendas.index', ['division_id' => $foreign->id]))->assertUnprocessable();
    $this->get(route('agendas.index', ['visibility' => 'INTERNAL', 'is_active' => 0]))->assertOk()->assertSee($inactive->title);
});

test('Kepala LPKA reads all active internal agendas and own institutional drafts', function () {
    $active = r4Agenda(extra: ['visibility' => 'INTERNAL', 'title' => 'Lembaga aktif']);
    $inactive = r4Agenda(extra: ['visibility' => 'INTERNAL', 'is_active' => false, 'title' => 'Lembaga nonaktif']);
    $head = User::factory()->create()->assignRole('kepala_lpka');
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($head)->get(route('agendas.index'))->assertOk()->assertSee($active->title)->assertSee($inactive->title);
    $this->get(route('agendas.show', $active))->assertOk();
    $this->get(route('agendas.show', $inactive))->assertOk();
    $this->actingAs($admin)->get(route('agendas.index'))->assertOk()->assertSee($inactive->title);
    $this->get(route('agendas.show', $inactive))->assertOk();
});

test('inactive missing-division revoked and restrictive mixed-role accounts fail closed', function (string $case) {
    $own = Division::factory()->create();
    $foreign = Division::factory()->create();
    $user = User::factory()->create(['division_id' => $own->id])->assignRole('super_admin');
    if ($case === 'inactive') {
        $user->update(['is_active' => false]);
    }
    if ($case === 'student') {
        $user->assignRole('mahasiswa');
    }
    if ($case === 'missing-division') {
        $user->assignRole('kepala_bagian');
        DB::table('users')->where('id', $user->id)->update(['division_id' => null]);
        $user->refresh();
    }
    if ($case === 'inactive-division') {
        $user->assignRole('kepala_bagian');
        $own->update(['is_active' => false]);
    }
    if ($case === 'revoked') {
        $user->roles()->firstOrFail()->revokePermissionTo('manage-settings');
    }
    if ($case === 'mixed-head') {
        $user->assignRole('kepala_bagian', 'kepala_lpka');
    }
    $agenda = r4Agenda(extra: ['visibility' => 'INTERNAL', 'division_id' => $foreign->id]);
    $create = $this->actingAs($user)->get(route('agendas.create'));
    $case === 'mixed-head' ? $create->assertOk() : $create->assertForbidden();
    $this->get(route('agendas.show', $agenda))->assertForbidden();
    expect(Gate::forUser($user)->allows('update', $agenda))->toBeFalse();
})->with(['inactive', 'student', 'missing-division', 'inactive-division', 'revoked', 'mixed-head']);

test('unverified administrators must verify email for internal agenda routes', function () {
    $admin = User::factory()->unverified()->create()->assignRole('super_admin');
    $this->actingAs($admin)->get(route('agendas.index'))->assertRedirect(route('verification.notice'));
});

test('calendar handles WIB midnight leap years multiday and exclusive end boundaries', function () {
    r4Agenda('2028-02-28 23:30', '2028-03-01 00:00', ['title' => 'Lewat tengah malam']);
    r4Agenda('2028-03-01 00:00', null, ['title' => 'Acara bulan Maret']);
    r4Agenda('2028-02-01 00:00', '2028-02-01 00:00', ['title' => 'Titik waktu']);
    r4Agenda('2028-01-30 10:00', '2028-02-02 10:00', ['title' => 'Lintas bulan']);
    r4Agenda('2028-02-29 10:00', null, ['title' => 'Privat leap', 'visibility' => 'INTERNAL']);
    $result = app(AgendaCalendarQuery::class)->execute(['month' => 2, 'year' => 2028]);
    $cells = collect($result['weeks'])->flatten(1)->filter()->keyBy('day');
    expect($cells)->toHaveCount(29)->and($cells[1]['count'])->toBe(2)->and($cells[2]['count'])->toBe(1)->and($cells[3]['count'])->toBe(0)->and($cells[28]['count'])->toBe(1)->and($cells[29]['count'])->toBe(1)->and($result['agendas']->total())->toBe(3);
    $this->get(route('public.agendas', ['month' => 2, 'year' => 2028, 'date' => '2028-02-29']))->assertOk()->assertSee('Lewat tengah malam')->assertDontSee('Privat leap')->assertDontSee('Acara bulan Maret')->assertDontSee('Lintas bulan');
    $march = app(AgendaCalendarQuery::class)->execute(['month' => 3, 'year' => 2028, 'date' => '2028-03-01']);
    expect($march['agendas']->pluck('title')->all())->toBe(['Acara bulan Maret']);
});

test('calendar default empty months year navigation and category filters work', function () {
    r4Agenda(extra: ['title' => 'Rapat bulan ini', 'category' => 'RAPAT']);
    r4Agenda(extra: ['title' => 'Pelatihan bulan ini', 'category' => 'PELATIHAN']);
    $this->get(route('public.agendas'))->assertOk()->assertSee('Oktober 2026');
    $this->get(route('public.agendas', ['category' => 'RAPAT']))->assertOk()->assertSee('Rapat bulan ini')->assertDontSee('Pelatihan bulan ini');
    $this->get(route('public.agendas', ['year' => 2027, 'month' => 1]))->assertOk()->assertSee('Belum ada agenda untuk periode dan filter ini.')->assertSee('year=2026', false)->assertSee('month=12', false);
    $this->get(route('public.agendas', ['year' => 2026, 'month' => 12]))->assertOk()->assertSee('year=2027', false);
    foreach ([[1900, 1, 'previousMonth'], [2100, 12, 'nextMonth']] as [$year, $month, $key]) {
        expect(app(AgendaCalendarQuery::class)->execute(['year' => $year, 'month' => $month])[$key])->toBeNull();
    }
});

test('invalid public calendar filters cannot widen scope or crash queries', function (array $filters) {
    $this->getJson(route('public.agendas', $filters))->assertUnprocessable();
})->with([[['month' => 13]], [['year' => 0]], [['date' => '2026-11-01']], [['date' => '2026-02-30']], [['category' => 'bad']], [['month' => ['1']]], [['visibility' => 'INTERNAL']], [['is_active' => 0]], [['division_id' => 1]], [['page' => -1]]]);

test('calendar uses bounded grouped counts and paginated agenda list', function () {
    Agenda::factory()->count(45)->create(['start_at' => '2026-10-08 02:00:00', 'is_active' => true, 'visibility' => 'PUBLIC']);
    DB::flushQueryLog();
    DB::enableQueryLog();
    $response = $this->get(route('public.agendas'))->assertOk()->assertSee('45 agenda yang dapat diakses.');
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();
    expect($queries->filter(fn ($sql) => str_contains($sql, 'agendas'))->count())->toBeLessThanOrEqual(3);
    $response->assertViewHas('agendas', fn ($rows) => count($rows) === 20 && $rows->total() === 45);
    $this->get(route('public.agendas', ['page' => 3]))->assertOk()->assertViewHas('agendas', fn ($rows) => count($rows) === 5);
});

test('private PDF versions retain bytes uploader metadata and a single current version', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $next = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda();
    $first = r4Upload($agenda, $admin, 'first.pdf');
    $bytes = Storage::disk('agenda_attachments')->get($first->file_path);
    $this->actingAs($admin)->get(route('agendas.show', $agenda))->assertOk()->assertSee('first.pdf')->assertDontSee($first->file_path);
    $second = r4Upload($agenda, $next, 'second.PDF');
    expect($first->fresh()->is_current)->toBeFalse()->and($second->version)->toBe(2)->and($second->getAttribute('uploaded_by'))->toBe($next->id)->and($agenda->fileVersions()->where('is_current', true)->count())->toBe(1)
        ->and(Storage::disk('agenda_attachments')->get($first->file_path))->toBe($bytes)->and($second->file_path)->toMatch('#^agendas/'.$agenda->id.'/[a-f0-9]{40}\.pdf$#')->and($agenda->fresh()->attachment_is_public)->toBeFalse();
    $this->get(route('agendas.files.download', $first))->assertOk()->assertHeader('x-content-type-options', 'nosniff');
    expect(fn () => $first->fresh()->update(['is_current' => true]))->toThrow(LogicException::class);
    expect(fn () => $first->delete())->toThrow(LogicException::class);
    expect(fn () => DB::transaction(fn () => DB::table('agenda_file_versions')->where('id', $first->id)->update(['is_current' => true])))->toThrow(QueryException::class);
    expect(config('filesystems.disks.agenda_attachments.serve'))->toBeFalse()->and(config('filesystems.disks.agenda_attachments.root'))->toBe(storage_path('app/agenda-private'));
});

test('invalid PDF types signatures sizes and name lengths are rejected without stored rows', function (string $case) {
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda();
    $upload = match ($case) {
        'executable' => UploadedFile::fake()->createWithContent('bad.php', '<?php echo 1;'),
        'renamed' => UploadedFile::fake()->createWithContent('fake.pdf', 'not a pdf'),
        'office' => UploadedFile::fake()->createWithContent('file.docx', 'PK office'),
        'empty' => UploadedFile::fake()->createWithContent('empty.pdf', ''),
        'large' => UploadedFile::fake()->create('large.pdf', 20481, 'application/pdf'),
        'long-name' => r4Pdf(str_repeat('a', 252).'.pdf'),
    };
    $this->actingAs($admin)->postJson(route('agendas.files.store', $agenda), ['file' => $upload])->assertUnprocessable()->assertJsonValidationErrors('file');
    expect(AgendaFileVersion::count())->toBe(0)->and(Storage::disk('agenda_attachments')->allFiles())->toBe([]);
})->with(['executable', 'renamed', 'office', 'empty', 'large', 'long-name']);

test('public attachment needs explicit current-version approval and replacement revokes it', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda();
    $first = r4Upload($agenda, $admin, 'public-first.pdf');
    $url = route('public.agenda-attachment', $agenda);
    $this->get($url)->assertNotFound();
    $this->get(route('public.agenda', $agenda))->assertOk()->assertDontSee('Unduh lampiran PDF')->assertDontSee('public-first.pdf');
    $this->actingAs($admin)->put(route('agendas.attachment.publish', $agenda), ['current_file_id' => $first->id, 'attachment_is_public' => 1])->assertSessionHasNoErrors();
    auth()->logout();
    $this->get($url)->assertOk()->assertDownload('public-first.pdf')->assertHeader('x-content-type-options', 'nosniff');
    $this->get(route('public.agenda', $agenda))->assertOk()->assertSee('Unduh lampiran PDF')->assertDontSee($first->file_path);
    $second = r4Upload($agenda, $admin, 'public-second.pdf');
    $this->get($url)->assertNotFound();
    $this->actingAs($admin)->putJson(route('agendas.attachment.publish', $agenda), ['current_file_id' => $first->id, 'attachment_is_public' => 1])->assertUnprocessable()->assertJsonValidationErrors('current_file_id');
    app(PublishAgendaAttachmentAction::class)->execute($agenda, $admin, $second->id, true);
    auth()->logout();
    $this->get($url)->assertOk()->assertDownload('public-second.pdf');
    $this->get(route('agendas.files.download', $first))->assertRedirect(route('login'));
});

test('deactivation visibility withdrawal and current file removal invalidate previous public URLs', function (string $case) {
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda();
    $file = r4Upload($agenda, $admin);
    app(PublishAgendaAttachmentAction::class)->execute($agenda, $admin, $file->id, true);
    $this->get(route('public.agenda-attachment', $agenda))->assertOk();
    if ($case === 'inactive') {
        $agenda->refresh()->update(['is_active' => false]);
    }
    if ($case === 'internal') {
        $agenda->refresh()->update(['visibility' => 'INTERNAL']);
    }
    if ($case === 'withdraw') {
        app(PublishAgendaAttachmentAction::class)->execute($agenda, $admin, $file->id, false);
    }
    if ($case === 'no-current') {
        DB::table('agenda_file_versions')->where('id', $file->id)->update(['is_current' => false]);
    }
    if ($case === 'soft-deleted') {
        DB::table('agendas')->where('id', $agenda->id)->update(['deleted_at' => now()]);
    }
    $this->get(route('public.agenda-attachment', $agenda))->assertNotFound();
    Storage::disk('agenda_attachments')->assertExists($file->file_path);
})->with(['inactive', 'internal', 'withdraw', 'no-current', 'soft-deleted']);

test('publication requires an active public agenda and its own current attachment', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $internal = r4Agenda(extra: ['visibility' => 'INTERNAL']);
    $file = r4Upload($internal, $admin);
    expect(fn () => app(PublishAgendaAttachmentAction::class)->execute($internal, $admin, $file->id, true))->toThrow(ValidationException::class);
    $other = r4Agenda();
    $otherFile = r4Upload($other, $admin);
    expect(fn () => app(PublishAgendaAttachmentAction::class)->execute($other, $admin, $file->id, true))->toThrow(ValidationException::class);
    $other->update(['is_active' => false]);
    expect(fn () => app(PublishAgendaAttachmentAction::class)->execute($other, $admin, $otherFile->id, true))->toThrow(ValidationException::class);
});

test('private attachment history enforces division account and anonymous isolation', function () {
    $own = Division::factory()->create();
    $foreign = Division::factory()->create();
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda(extra: ['visibility' => 'INTERNAL', 'division_id' => $own->id]);
    $file = r4Upload($agenda, $admin);
    $head = User::factory()->create(['division_id' => $own->id])->assignRole('kepala_bagian');
    $this->actingAs($head)->get(route('agendas.files.download', $file))->assertOk();
    foreach ([User::factory()->create(['division_id' => $foreign->id])->assignRole('kepala_bagian'), User::factory()->create()->assignRole('mahasiswa')] as $outsider) {
        $this->actingAs($outsider)->get(route('agendas.files.download', $file))->assertForbidden();
    }
    auth()->logout();
    $this->get(route('public.agenda-attachment', $agenda))->assertNotFound();
    $this->get('/storage/'.$file->file_path)->assertForbidden();
    $this->get('/storage/agenda-private/'.$file->file_path)->assertForbidden();
    $this->actingAs($head);
    $head->update(['is_active' => false]);
    $this->get(route('agendas.files.download', $file))->assertForbidden();
});

test('foreign public agenda does not expose private historical attachments to division heads', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda(extra: ['division_id' => Division::factory()->create()->id]);
    $old = r4Upload($agenda, $admin, 'private-old.pdf');
    $current = r4Upload($agenda, $admin, 'private-current.pdf');
    $head = User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole('kepala_bagian');
    $this->actingAs($head)->get(route('agendas.show', $agenda))->assertOk()->assertDontSee('private-old.pdf')->assertDontSee('private-current.pdf');
    $this->get(route('agendas.files.download', $current))->assertForbidden();
    app(PublishAgendaAttachmentAction::class)->execute($agenda, $admin, $current->id, true);
    $this->get(route('agendas.show', $agenda))->assertOk()->assertSee('private-current.pdf')->assertDontSee('private-old.pdf');
    $this->get(route('agendas.files.download', $current))->assertOk();
    $this->get(route('agendas.files.download', $old))->assertForbidden();
});

test('download rejects corrupt cross-archive or traversal paths', function (string $case) {
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda();
    $file = r4Upload($agenda, $admin);
    $path = match ($case) {
        'traversal' => '../private/file.pdf', 'foreign' => 'agendas/999/'.basename($file->file_path), 'missing' => 'agendas/'.$agenda->id.'/'.str_repeat('a', 40).'.pdf'
    };
    DB::table('agenda_file_versions')->where('id', $file->id)->update(['file_path' => $path]);
    $this->actingAs($admin)->get(route('agendas.files.download', $file))->assertNotFound();
})->with(['traversal', 'foreign', 'missing']);

test('failed audit transaction rolls back metadata version current marker and new bytes', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda();
    $old = r4Upload($agenda, $admin);
    $before = $agenda->fresh()->getAttributes();
    $files = Storage::disk('agenda_attachments')->allFiles();
    $this->mock(AuditRecorder::class, fn ($mock) => $mock->shouldReceive('record')->andThrow(new RuntimeException('Audit unavailable')));
    expect(fn () => app(SaveAgendaAction::class)->execute($agenda, $admin, ['file' => r4Pdf('new.pdf')]))->toThrow(RuntimeException::class);
    expect($agenda->fresh()->getAttributes())->toBe($before)->and($old->fresh()->is_current)->toBeTrue()->and(AgendaFileVersion::count())->toBe(1)->and(Storage::disk('agenda_attachments')->allFiles())->toBe($files);
    expect(fn () => app(SaveAgendaAction::class)->execute($agenda, $admin, r4Payload(['title' => 'Should roll back'])))->toThrow(RuntimeException::class);
    expect($agenda->fresh()->getAttributes())->toBe($before);
});

test('storage failure leaves previous current file and agenda untouched', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda();
    $old = r4Upload($agenda, $admin);
    $disk = Storage::disk('agenda_attachments');
    $failedDisk = Mockery::mock(Filesystem::class);
    $failedDisk->shouldReceive('putFileAs')->once()->andReturn(false);
    Storage::shouldReceive('disk')->with('agenda_attachments')->andReturn($failedDisk);
    expect(fn () => app(SaveAgendaAction::class)->execute($agenda, $admin, ['file' => r4Pdf()]))->toThrow(RuntimeException::class);
    expect($old->fresh()->is_current)->toBeTrue()->and(AgendaFileVersion::count())->toBe(1);
    expect($disk->exists($old->file_path))->toBeTrue();
});

test('safe deletion retains audit and refuses active or versioned agendas', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $active = r4Agenda();
    $this->actingAs($admin)->delete(route('agendas.destroy', $active))->assertForbidden();
    $withFile = r4Agenda(extra: ['is_active' => false]);
    r4Upload($withFile, $admin);
    $this->delete(route('agendas.destroy', $withFile))->assertForbidden();
    expect(fn () => $withFile->delete())->toThrow(LogicException::class);
    $draft = r4Agenda(extra: ['is_active' => false]);
    $this->delete(route('agendas.destroy', $draft))->assertRedirect(route('agendas.index'));
    $this->assertSoftDeleted($draft);
    expect(AuditLog::where('event', 'AGENDA_DELETED')->where('subject_id', $draft->id)->exists())->toBeTrue();
    expect(fn () => $draft->forceDelete())->toThrow(LogicException::class);
});

test('agenda audit excludes text file paths and titles and logs publication changes separately', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = app(SaveAgendaAction::class)->execute(null, $admin, r4Payload(['title' => 'SECRET-TITLE', 'description' => 'SECRET-BODY', 'visibility' => 'PUBLIC', 'file' => r4Pdf('SECRET-FILENAME.pdf')]));
    $file = $agenda->currentFile;
    app(PublishAgendaAttachmentAction::class)->execute($agenda, $admin, $file->id, true);
    app(SaveAgendaAction::class)->execute($agenda, $admin, ['file' => r4Pdf()]);
    $logs = AuditLog::where('event', 'like', 'AGENDA_%')->get();
    expect($logs->toJson())->not->toContain('SECRET-', $file->file_path)->and($logs->pluck('event')->all())->toContain('AGENDA_CREATED', 'AGENDA_FILE_UPLOADED', 'AGENDA_FILE_REPLACED', 'AGENDA_ATTACHMENT_PUBLICATION_CHANGED');
    expect($logs->where('event', 'AGENDA_UPDATED'))->toHaveCount(0);
});

test('homepage includes only bounded chronological upcoming or ongoing public agenda and preserves news', function () {
    for ($n = 0; $n < 6; $n++) {
        r4Agenda('2026-10-'.(10 + $n).' 09:00', extra: ['title' => 'Agenda urut '.$n]);
    }
    r4Agenda('2026-10-07 09:00', '2026-10-08 10:00', ['title' => 'Sedang berlangsung']);
    r4Agenda('2026-10-01 09:00', extra: ['title' => 'Sudah lewat']);
    r4Agenda(extra: ['title' => 'Rahasia beranda', 'visibility' => 'INTERNAL']);
    r4Agenda(extra: ['title' => 'Nonaktif beranda', 'is_active' => false]);
    $category = PostCategory::create(['name' => 'Berita resmi', 'slug' => 'berita-resmi']);
    $news = Post::create(['category_id' => $category->id, 'title' => 'Berita tetap tampil', 'slug' => 'berita-tetap', 'content' => 'Isi berita', 'status' => 'PUBLISHED', 'published_at' => now()->subHour()]);
    $this->get(route('home'))->assertOk()->assertSeeInOrder(['Berita terbaru', 'Berita tetap tampil', 'id="agenda-heading"', 'Sedang berlangsung', 'Agenda urut 0', 'Agenda urut 2', 'Portal UMTAS'], false)
        ->assertDontSee('id="ormawa-heading"', false)->assertDontSee('Agenda urut 3')->assertDontSee('Sudah lewat')->assertDontSee('Rahasia beranda')->assertDontSee('Nonaktif beranda')->assertSee('href="'.route('public.agendas').'" class="home-more-link">Lihat semua agenda', false);
    $this->get(route('public.news'))->assertOk()->assertSee($news->title);
    $this->get(route('public.article', $news->slug))->assertOk()->assertSee('Isi berita');
});

test('public desktop mobile navigation and empty states work while internal menu remains authorized', function () {
    $response = $this->get(route('home'))->assertOk()->assertSee('Belum ada agenda publik yang akan datang.');
    expect(substr_count($response->getContent(), 'href="'.route('public.agendas').'"'))->toBeGreaterThanOrEqual(3);
    $student = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertDontSee('Agenda &amp; Kalender', false)->assertDontSee(route('agendas.index'), false);
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee(route('administration.index'), false);
    $this->get(route('administration.index'))->assertOk()->assertSee(route('agendas.index'), false);
});

test('additive agenda migrations can run twice on a populated separate SQLite schema', function () {
    config(['database.connections.r4_schema' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
    $previous = DB::getDefaultConnection();
    DB::setDefaultConnection('r4_schema');
    try {
        Schema::create('users', fn (Blueprint $table) => $table->id());
        Schema::create('divisions', fn (Blueprint $table) => $table->id());
        Schema::create('historical', function (Blueprint $table) {
            $table->id();
            $table->string('payload');
        });
        DB::table('historical')->insert(['id' => 1, 'payload' => 'Keep original data']);
        $before = DB::table('historical')->get()->toJson();
        foreach (['2026_10_08_000007_create_agendas_table.php', '2026_10_08_000008_create_agenda_file_versions_table.php'] as $name) {
            $migration = require database_path('migrations/'.$name);
            $migration->up();
            $migration->up();
        }
        expect(Schema::hasTable('agendas'))->toBeTrue()->and(Schema::hasTable('agenda_file_versions'))->toBeTrue()->and(DB::table('historical')->get()->toJson())->toBe($before)->and(DB::table('agendas')->count())->toBe(0);
    } finally {
        DB::setDefaultConnection($previous);
        DB::purge('r4_schema');
    }
});

test('model receives timezone-aware dates without losing the UTC instant', function () {
    $agenda = Agenda::factory()->create(['start_at' => CarbonImmutable::parse('2026-12-31 23:50', 'Asia/Jakarta'), 'end_at' => CarbonImmutable::parse('2027-01-01 00:20', 'Asia/Jakarta')]);
    expect($agenda->fresh()->start_at->format('Y-m-d H:i:s'))->toBe('2026-12-31 16:50:00')->and($agenda->fresh()->end_at->format('Y-m-d H:i:s'))->toBe('2026-12-31 17:20:00');
});

test('oversized actual PDF bytes are refused by the Action independently of HTTP validation', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda();
    $file = tmpfile();
    fwrite($file, "%PDF-1.4\n");
    ftruncate($file, 21 * 1024 * 1024);
    $upload = new UploadedFile(stream_get_meta_data($file)['uri'], 'oversized.pdf', 'application/pdf', null, true);
    try {
        expect(fn () => app(SaveAgendaAction::class)->execute($agenda, $admin, ['file' => $upload]))->toThrow(ValidationException::class);
        expect(AgendaFileVersion::count())->toBe(0)->and(Storage::disk('agenda_attachments')->allFiles())->toBe([]);
    } finally {
        fclose($file);
    }
});

test('division reassignment immediately changes private historical download authorization', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $firstDivision = Division::factory()->create();
    $secondDivision = Division::factory()->create();
    $firstHead = User::factory()->create(['division_id' => $firstDivision->id])->assignRole('kepala_bagian');
    $secondHead = User::factory()->create(['division_id' => $secondDivision->id])->assignRole('kepala_bagian');
    $agenda = r4Agenda(extra: ['visibility' => 'INTERNAL', 'division_id' => $firstDivision->id]);
    $file = r4Upload($agenda, $admin);
    $this->actingAs($firstHead)->get(route('agendas.files.download', $file))->assertOk();
    app(SaveAgendaAction::class)->execute($agenda, $admin, r4Payload(['division_id' => $secondDivision->id]));
    $this->get(route('agendas.files.download', $file))->assertForbidden();
    $this->actingAs($secondHead)->get(route('agendas.files.download', $file))->assertOk();
    Storage::disk('agenda_attachments')->assertExists($file->file_path);
});

test('failed file audit on creation removes the new root and stored file', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->mock(AuditRecorder::class, function ($mock) {
        $mock->shouldReceive('record')->withArgs(fn ($event) => $event === 'AGENDA_CREATED')->once();
        $mock->shouldReceive('record')->withArgs(fn ($event) => $event === 'AGENDA_FILE_UPLOADED')->once()->andThrow(new RuntimeException('Audit failed'));
    });
    expect(fn () => app(SaveAgendaAction::class)->execute(null, $admin, r4Payload(['file' => r4Pdf()])))->toThrow(RuntimeException::class);
    expect(Agenda::count())->toBe(0)->and(AgendaFileVersion::count())->toBe(0)->and(Storage::disk('agenda_attachments')->allFiles())->toBe([]);
});

test('failed deletion audit restores the inactive root', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda(extra: ['is_active' => false]);
    $this->mock(AuditRecorder::class, fn ($mock) => $mock->shouldReceive('record')->andThrow(new RuntimeException('Audit failed')));
    expect(fn () => app(DeleteAgendaAction::class)->execute($agenda, $admin))->toThrow(RuntimeException::class);
    expect($agenda->fresh()->trashed())->toBeFalse();
});

test('retained version history is paginated without per-file parent queries', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda();
    for ($i = 1; $i <= 23; $i++) {
        r4Upload($agenda, $admin, 'version-'.$i.'.pdf');
    }
    $this->actingAs($admin);
    DB::flushQueryLog();
    DB::enableQueryLog();
    $response = $this->get(route('agendas.show', $agenda))->assertOk()->assertSee('version-23.pdf')->assertDontSee('version-1.pdf');
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();
    expect($queries->filter(fn ($sql) => str_contains($sql, 'agendas'))->count())->toBeLessThanOrEqual(2);
    $response->assertViewHas('files', fn ($files) => count($files) === 20 && $files->total() === 23);
    $this->get(route('agendas.show', [$agenda, 'page' => 2]))->assertOk()->assertSee('version-1.pdf');
});

test('database foreign keys retain linked agendas and files while deleted actors become null', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $division = Division::factory()->create();
    $agenda = app(SaveAgendaAction::class)->execute(null, $admin, r4Payload(['division_id' => $division->id, 'file' => r4Pdf()]));
    $file = $agenda->currentFile;
    expect(fn () => DB::transaction(fn () => DB::table('divisions')->where('id', $division->id)->delete()))->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => DB::table('agendas')->where('id', $agenda->id)->delete()))->toThrow(QueryException::class);
    $admin->forceDelete();
    expect($agenda->fresh()->getAttribute('created_by'))->toBeNull()->and($agenda->fresh()->getAttribute('updated_by'))->toBeNull()->and($file->fresh()->getAttribute('uploaded_by'))->toBeNull()->and(AuditLog::where('event', 'AGENDA_CREATED')->exists())->toBeTrue();
    Storage::disk('agenda_attachments')->assertExists($file->file_path);
});

test('a failed publication audit cannot expose the previously private version', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $agenda = r4Agenda();
    $file = r4Upload($agenda, $admin);
    $this->mock(AuditRecorder::class, fn ($mock) => $mock->shouldReceive('record')->andThrow(new RuntimeException('Audit failed')));
    expect(fn () => app(PublishAgendaAttachmentAction::class)->execute($agenda, $admin, $file->id, true))->toThrow(RuntimeException::class);
    expect($agenda->fresh()->attachment_is_public)->toBeFalse();
    $this->get(route('public.agenda-attachment', $agenda))->assertNotFound();
});
