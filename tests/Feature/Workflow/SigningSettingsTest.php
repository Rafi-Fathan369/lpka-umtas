<?php

use App\Actions\Submissions\SaveSigningAssetsAction;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\SigningAsset;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\SigningAssets;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('submissions');
    $this->head = User::factory()->create()->assignRole('kepala_lpka');
});

test('only the active verified institution head can manage or preview their own saved images', function () {
    $settings = route('signing-settings.index');
    $this->get($settings)->assertRedirect(route('login'));
    $this->actingAs($this->head)->get($settings)->assertOk()->assertSee('Simpan gambar');
    $this->post(route('signing-settings.store'), ['signature' => UploadedFile::fake()->image('ttd.png', 240, 80)])->assertRedirect($settings);
    $asset = SigningAsset::sole();
    $image = route('signing-settings.image', $asset);
    $this->get($image)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
    foreach (['super_admin', 'mahasiswa', 'kepala_bagian', 'kepala_lpka'] as $role) {
        $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null])->assignRole($role);
        $this->actingAs($actor)->get($image)->assertForbidden();
        if ($role !== 'kepala_lpka') {
            $this->get($settings)->assertForbidden();
            $this->post(route('signing-settings.store'), ['signature' => UploadedFile::fake()->image('ttd.png')])->assertForbidden();
        }
    }
    $service = app(SigningAssets::class);
    $this->head->update(['is_active' => false]);
    expect($service->canManage($this->head->fresh()))->toBeFalse();
    $this->head->forceFill(['is_active' => true, 'email_verified_at' => null])->save();
    expect($service->canManage($this->head->fresh()))->toBeFalse();
    $this->head->forceFill(['email_verified_at' => now()])->save();
    $this->head->assignRole('mahasiswa');
    expect($service->canManage($this->head->fresh()))->toBeFalse();
});

test('saved images are privately versioned and removing a stamp preserves historical bytes', function () {
    $action = app(SaveSigningAssetsAction::class);
    $action->execute($this->head, ['signature' => UploadedFile::fake()->image('ttd.png', 240, 80), 'stamp' => UploadedFile::fake()->image('cap.jpg', 100, 100)]);
    $old = SigningAsset::where('kind', 'signature')->sole();
    $bytes = Storage::disk('submissions')->get($old->getAttribute('file_path'));
    expect($old->getAttribute('file_path'))->toStartWith('signing-assets/'.$this->head->id.'/')->and($old->getAttribute('original_name'))->toBe('ttd.png');
    $action->execute($this->head, []);
    expect(SigningAsset::count())->toBe(2);
    $action->execute($this->head, ['signature' => UploadedFile::fake()->image('new.png', 300, 100)]);
    $current = SigningAsset::where('kind', 'signature')->where('is_current', true)->sole();
    expect($current->getAttribute('version'))->toBe(2)->and($old->fresh()->getAttribute('is_current'))->toBeFalse()->and(Storage::disk('submissions')->get($old->getAttribute('file_path')))->toBe($bytes);
    $this->actingAs($this->head)->get(route('signing-settings.image', $old))->assertForbidden();
    expect(fn () => $current->update(['file_path' => 'changed']))->toThrow(LogicException::class);
    expect(fn () => $current->delete())->toThrow(LogicException::class);
    $duplicate = $current->getAttributes();
    unset($duplicate['id'], $duplicate['current_kind']);
    $duplicate['version'] = 3;
    $duplicate['file_path'] = 'signing-assets/'.$this->head->id.'/'.str_repeat('a', 40).'.png';
    expect(fn () => SigningAsset::create($duplicate))->toThrow(QueryException::class);
    $action->execute($this->head, ['remove_stamp' => true]);
    $count = AuditLog::where('event', 'SIGNING_ASSET_UPDATED')->count();
    $action->execute($this->head, ['remove_stamp' => true]);
    expect(SigningAsset::where('kind', 'stamp')->where('is_current', true)->count())->toBe(0)->and(SigningAsset::count())->toBe(3)->and(AuditLog::where('event', 'SIGNING_ASSET_UPDATED')->count())->toBe($count);
    expect(Storage::disk('submissions')->allFiles())->toHaveCount(3);
});

test('invalid image uploads return to settings rather than the last private preview', function (string $case) {
    $image = match ($case) {
        'svg' => UploadedFile::fake()->createWithContent('ttd.svg', '<svg/>'),
        'mismatch' => UploadedFile::fake()->createWithContent('ttd.png', '<?php echo 1;'),
        'oversized' => UploadedFile::fake()->image('ttd.png')->size(4097),
        'dimensions' => UploadedFile::fake()->image('ttd.png', 3001, 10),
    };
    $this->actingAs($this->head)->withSession(['_previous.url' => route('signing-settings.image', 1)])
        ->post(route('signing-settings.store'), ['signature' => $image])->assertRedirect(route('signing-settings.index'))->assertSessionHasErrors('signature');
    expect(SigningAsset::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toBe([]);
})->with(['svg', 'mismatch', 'oversized', 'dimensions']);

test('failed audit leaves the previous configured images active and cleans only new bytes', function () {
    $action = app(SaveSigningAssetsAction::class);
    $action->execute($this->head, ['signature' => UploadedFile::fake()->image('old.png')]);
    $old = SigningAsset::sole();
    $before = Storage::disk('submissions')->allFiles();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('audit unavailable'));
    expect(fn () => $action->execute($this->head, ['signature' => UploadedFile::fake()->image('new.png')]))->toThrow(RuntimeException::class);
    expect(SigningAsset::count())->toBe(1)->and($old->fresh()->getAttribute('is_current'))->toBeTrue()->and(Storage::disk('submissions')->allFiles())->toBe($before);
});
