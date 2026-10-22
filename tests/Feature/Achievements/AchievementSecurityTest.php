<?php

use App\Models\Achievement;
use App\Models\AchievementFile;
use App\Models\AchievementOption;
use App\Services\Achievements\AchievementQuery;
use App\Services\Users\UserRetention;
use Database\Seeders\AchievementOptionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/../../Support/AchievementFixtures.php';

beforeEach(function () {
    $this->seed(AchievementOptionSeeder::class);
    Storage::fake('submissions');
});

it('requires authentication for every achievement surface and file', function () {
    $owner = achievementActor('mahasiswa');
    $data = achievementPayload($owner);
    $data['certificate_file'] = UploadedFile::fake()->createWithContent('cert.pdf', "%PDF-1.4\nprivate\n%%EOF");
    $record = achievementSave($owner, $data);
    foreach ([route('achievements.index'), route('achievements.create'), route('achievements.show', $record), route('achievements.file', $record->files()->sole()), route('achievements.export')] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
});

it('keeps PMB correction notes pending and visible only within authorized records with escaped output', function () {
    $owner = achievementActor('mahasiswa');
    $pmb = achievementActor('kepala_bagian');
    $other = achievementActor('mahasiswa');
    $record = achievementSave($owner);
    achievementTransition($record, $pmb, 'note', ['reason' => 'Periksa <script>alert(1)</script> sertifikat.']);
    expect($record->fresh()->status)->toBe('PENDING')->and($record->verifications()->count())->toBe(0);
    $this->actingAs($owner)->get(route('achievements.show', $record))->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    $this->actingAs($other)->get(route('achievements.show', $record))->assertForbidden();
});

it('denies verification after a PMB capability revocation or division deactivation and rejects mixed roles', function () {
    $owner = achievementActor('mahasiswa');
    $pmb = achievementActor('kepala_bagian');
    $record = achievementSave($owner);
    $pmb->roles->first()->revokePermissionTo('review-division-submission');
    $this->actingAs($pmb)->post(route('achievements.transition', [$record, 'verify']), ['confirmed' => 1, 'revision' => 1])->assertForbidden();
    $pmb->roles->first()->givePermissionTo('review-division-submission');
    $pmb->assignRole('super_admin');
    $this->post(route('achievements.transition', [$record, 'verify']), ['confirmed' => 1, 'revision' => 1])->assertForbidden();
    $pmb->removeRole('super_admin');
    $pmb->division->update(['is_active' => false]);
    $this->post(route('achievements.transition', [$record, 'verify']), ['confirmed' => 1, 'revision' => 1])->assertForbidden();
});

it('enforces one current evidence file per slot and immutable ordinary evidence updates', function () {
    $owner = achievementActor('mahasiswa');
    $data = achievementPayload($owner);
    $data['certificate_file'] = UploadedFile::fake()->createWithContent('cert.pdf', "%PDF-1.4\nprivate\n%%EOF");
    $record = achievementSave($owner, $data);
    $file = $record->files()->sole();
    $attributes = Arr::except($file->getAttributes(), ['id', 'current_slot']);
    $attributes['version'] = 2;
    $attributes['file_path'] = 'another-unique-path.pdf';
    expect(fn () => DB::transaction(fn () => DB::table('achievement_files')->insert($attributes)))->toThrow(QueryException::class);
    expect($record->files()->where('is_current', true)->count())->toBe(1);
    expect(fn () => $file->update(['is_current' => false]))->toThrow(LogicException::class);
});

it('rejects storage path injection and invalid image executable or oversized evidence without retaining bytes', function () {
    $owner = achievementActor('mahasiswa');
    $data = achievementPayload($owner);
    $data['certificate_file'] = UploadedFile::fake()->createWithContent('cert.pdf', "%PDF-1.4\nprivate\n%%EOF");
    $record = achievementSave($owner, $data);
    $file = $record->files()->sole();
    DB::table('achievement_files')->where('id', $file->id)->update(['file_path' => '../outside.pdf']);
    $this->actingAs($owner)->get(route('achievements.file', $file))->assertNotFound();
    DB::table('achievement_files')->where('id', $file->id)->update(['file_path' => $file->file_path]);
    foreach ([UploadedFile::fake()->createWithContent('photo.png', '<svg onload="alert(1)"/>'), UploadedFile::fake()->createWithContent('cert.exe', "%PDF-1.4\n%%EOF"), UploadedFile::fake()->create('large.pdf', 20481, 'application/pdf')] as $upload) {
        $payload = [...achievementPayload($owner), 'photo_file' => $upload];
        expect(fn () => achievementSave($owner, $payload))->toThrow(ValidationException::class);
    }
    expect(Achievement::count())->toBe(1)->and(Storage::disk('submissions')->allFiles())->toBe([$file->file_path]);
});

it('accepts authentic image evidence and links two advisers to separately retained assignment slots', function () {
    $admin = achievementActor('super_admin');
    $data = achievementPayload();
    $data['photo_file'] = UploadedFile::fake()->image('photo.png', 12, 12);
    $data['advisers'] = [
        ['key' => (string) Str::uuid(), 'name' => 'Dosen Satu', 'assignment_url' => 'https://example.org/surat'],
        ['key' => (string) Str::uuid(), 'name' => 'Dosen Dua', 'file' => UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\nletter\n%%EOF")],
    ];
    $duplicate = $data;
    $duplicate['advisers'][1]['key'] = strtoupper($duplicate['advisers'][0]['key']);
    expect(fn () => achievementSave($admin, $duplicate))->toThrow(ValidationException::class);
    $record = achievementSave($admin, $data);
    expect($record->files()->count())->toBe(2)->and($record->advisers()->count())->toBe(2);
    $photo = $record->files()->where('slot', 'photo')->sole();
    $this->actingAs($admin)->get(route('achievements.file', $photo))->assertOk()->assertHeader('Content-Type', 'image/png');
});

it('exports all matching records beyond the first page and preserves NIM as text', function () {
    $admin = achievementActor('super_admin');
    for ($index = 1; $index <= 23; $index++) {
        $data = achievementPayload();
        $data['competition'] = 'Kompetisi ke '.$index;
        $data['participants'][0]['nim'] = '000'.$index;
        achievementSave($admin, $data);
    }
    $this->actingAs($admin)->get(route('achievements.index'))->assertOk()->assertViewHas('records', fn ($records) => $records->count() === 20 && $records->total() === 23);
    $response = $this->get(route('achievements.export', ['status' => '']))->assertOk();
    $path = $response->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    $xml = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
    $xml->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    expect($xml->xpath('//s:row'))->toHaveCount(24)->and($zip->getFromName('xl/worksheets/sheet1.xml'))->toContain('0001', 'Kompetisi ke 23');
    $zip->close();
    unlink($path);
});

it('separates participant rank from prize winners and filters by rank without duplicating totals', function () {
    $admin = achievementActor('super_admin');
    $data = achievementPayload();
    $data['rank_id'] = AchievementOption::where('code', 'PARTICIPANT')->value('id');
    achievementSave($admin, $data);
    achievementSave($admin);
    $stats = app(AchievementQuery::class)->statistics($admin, ['rank_id' => $data['rank_id']]);
    expect($stats['totals']['total'])->toBe(1)->and($stats['ranks'])->toHaveCount(1)->and($stats['ranks'][0]['label'])->toBe('PARTICIPANT');
});

it('retains accounts attributed to achievement data using the existing user retention mechanism', function () {
    $owner = achievementActor('mahasiswa');
    $record = achievementSave($owner);
    expect(app(UserRetention::class)->hasHistory($owner))->toBeTrue();
    $owner->delete();
    expect($record->fresh()->owner_id)->toBe($owner->id)->and(Achievement::count())->toBe(1)->and(AchievementFile::count())->toBe(0);
});
