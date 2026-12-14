<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Submissions\CreateSubmissionAction;
use App\Actions\Submissions\SubmitSubmissionAction;
use App\Livewire\Settings\Profile;
use App\Livewire\Settings\Security;
use App\Models\Division;
use App\Models\ExternalIdentity;
use App\Models\Ormawa;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Users\AccountProfile;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function workspaceStudent(array $attributes = []): User
{
    return User::factory()->create($attributes + ['nim' => fake()->unique()->numerify('2026######'), 'phone' => '081234567890',
        'study_program' => 'Prodi sesuai data pemohon', 'faculty' => 'Fakultas sesuai data pemohon', 'entry_year' => 2026])->assignRole('mahasiswa');
}

test('workspace shows profile security and authorized signing tabs in light mode for each role', function (string $role) {
    $division = $role === 'kepala_bagian' ? Division::factory()->create() : null;
    $user = User::factory()->create(['division_id' => $division?->id])->assignRole($role);
    $html = $this->actingAs($user)->get(route('profile.edit'))->assertOk();
    $html->assertSee('data-account-settings', false)->assertDontSee('$flux.appearance', false)->assertDontSee('Ikuti perangkat');
    $dom = new DOMDocument;
    $dom->loadHTML($html->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($dom);
    $expected = [route('profile.edit'), route('security.edit')];
    if ($role === 'kepala_lpka') {
        $expected[] = route('signing-settings.index');
    }
    $actual = [];
    foreach ($xpath->query('//nav[@aria-label="Pengaturan akun"]//a') as $link) {
        $actual[] = $link->getAttribute('href');
    }
    expect($actual)->toBe($expected);
    if ($role === 'mahasiswa') {
        $html->assertSee('profile-nim')->assertSee('profile-study-program')->assertSee('profile-entry-year');
    } else {
        $html->assertDontSee('profile-nim')->assertDontSee('profile-study-program')->assertDontSee('profile-entry-year');
    }
    $this->get(route('appearance.edit'))->assertRedirect(route('profile.edit'));
})->with(['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka']);

test('student saves complete profile with optional official organization and verification on email change', function () {
    Notification::fake();
    $user = workspaceStudent();
    $organization = Ormawa::factory()->create(['is_active' => true]);
    $this->actingAs($user);
    Livewire::test(Profile::class)->set('name', 'Nama mahasiswa')->set('email', 'changed@example.test')
        ->set('phone', '+6281234567890')->set('ormawa_id', (string) $organization->id)->call('updateProfileInformation')->assertHasNoErrors();
    $user->refresh();
    expect($user->name)->toBe('Nama mahasiswa')->and($user->ormawa_id)->toBe($organization->id)->and($user->email_verified_at)->toBeNull()
        ->and(app(AccountProfile::class)->percentage($user))->toBe(100)->and($user->hasRole('mahasiswa'))->toBeTrue()->and($user->division_id)->toBeNull();
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('student validation rejects duplicate nim email invalid phone future year and nonexistent organization', function () {
    $other = workspaceStudent();
    $user = workspaceStudent();
    $this->actingAs($user);
    Livewire::test(Profile::class)->set('nim', $other->nim)->set('email', $other->email)->set('phone', 'not-a-phone')
        ->set('entry_year', (string) (now()->year + 1))->set('ormawa_id', '999999')->call('updateProfileInformation')
        ->assertHasErrors(['nim', 'email', 'phone', 'entry_year', 'ormawa_id']);
    expect($user->fresh()->email)->toBe($user->email);
});

test('required student fields and completion do not depend on photo faculty or organization', function () {
    $user = workspaceStudent(['nim' => null, 'phone' => null, 'study_program' => null, 'entry_year' => null, 'faculty' => null]);
    $this->actingAs($user);
    Livewire::test(Profile::class)->call('updateProfileInformation')->assertHasErrors(['nim', 'phone', 'study_program', 'entry_year']);
    expect(app(AccountProfile::class)->missing($user))->toEqual(['Nomor WhatsApp', 'NIM', 'Program Studi', 'Tahun angkatan']);
    Livewire::test(Profile::class)->set('nim', '202612345')->set('phone', '081234567890')->set('study_program', 'Nama resmi dari pemohon')
        ->set('entry_year', '2026')->call('updateProfileInformation')->assertHasNoErrors();
    expect(app(AccountProfile::class)->percentage($user->fresh()))->toBe(100);
});

test('internal account ignores injected academic fields and retains role and division', function () {
    $division = Division::factory()->create();
    $user = User::factory()->create(['division_id' => $division->id, 'phone' => '081234567890'])->assignRole('kepala_bagian');
    $this->actingAs($user);
    Livewire::test(Profile::class)->set('name', 'Kepala Bagian')->set('nim', 'INJECTED')->set('study_program', 'INJECTED')->call('updateProfileInformation')->assertHasNoErrors();
    expect($user->fresh()->nim)->toBeNull()->and($user->fresh()->study_program)->toBeNull()->and($user->fresh()->division_id)->toBe($division->id)->and($user->fresh()->getRoleNames()->all())->toBe(['kepala_bagian']);
});

test('photo upload replacement removal and own-only delivery use private storage', function () {
    Storage::fake('public_media');
    $user = workspaceStudent();
    $this->actingAs($user);
    Livewire::test(Profile::class)->set('photo', UploadedFile::fake()->image('first.jpg'))->call('savePhoto')->assertHasNoErrors();
    $first = $user->fresh()->avatar_path;
    expect($first)->toStartWith('avatars/'.$user->id.'/');
    Storage::disk('public_media')->assertExists($first);
    $this->get(route('profile.photo'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Content-Type', 'image/jpeg');
    Livewire::test(Profile::class)->set('photo', UploadedFile::fake()->image('second.png'))->call('savePhoto')->assertHasNoErrors();
    $second = $user->fresh()->avatar_path;
    expect($second)->not->toBe($first);
    Storage::disk('public_media')->assertMissing($first)->assertExists($second);
    $other = workspaceStudent();
    $this->actingAs($other)->get(route('profile.photo', ['user_id' => $user->id]))->assertNotFound();
    $this->actingAs($user);
    Livewire::test(Profile::class)->call('removePhoto')->assertHasNoErrors();
    expect($user->fresh()->avatar_path)->toBeNull();
    Storage::disk('public_media')->assertMissing($second);
    $this->get(route('profile.photo'))->assertNotFound();
    auth()->logout();
    $this->get(route('profile.photo'))->assertRedirect(route('login'));
});

test('unsafe or oversized profile images are rejected', function (string $kind) {
    Storage::fake('public_media');
    $this->actingAs(workspaceStudent());
    $file = match ($kind) {
        'size' => UploadedFile::fake()->image('large.jpg')->size(2049),
        'dimensions' => UploadedFile::fake()->image('huge.png', 4097, 1),
        'svg' => UploadedFile::fake()->createWithContent('photo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        'fake' => UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo "not an image";'),
        'extension' => UploadedFile::fake()->image('photo.gif'),
    };
    Livewire::test(Profile::class)->set('photo', $file)->call('savePhoto')->assertHasErrors('photo');
    expect(Storage::disk('public_media')->allFiles('avatars'))->toBe([]);
})->with(['size', 'dimensions', 'svg', 'fake', 'extension']);

test('profile accepts each supported photo format', function (string $extension) {
    Storage::fake('public_media');
    $user = workspaceStudent();
    $this->actingAs($user);
    Livewire::test(Profile::class)->set('photo', UploadedFile::fake()->image('portrait.'.$extension))->call('savePhoto')->assertHasNoErrors();
    Storage::disk('public_media')->assertExists($user->fresh()->avatar_path);
    $this->get(route('profile.photo'))->assertOk();
})->with(['jpg', 'png', 'webp']);

test('unique nim is enforced in the database and retained emails cannot be claimed with changed casing', function () {
    $other = workspaceStudent(['email' => 'Retained@Example.test']);
    $user = workspaceStudent();
    $this->actingAs($user);
    Livewire::test(Profile::class)->set('email', 'retained@example.test')->call('updateProfileInformation')->assertHasErrors('email');
    expect(fn () => $user->forceFill(['nim' => $other->nim])->save())->toThrow(QueryException::class);
});

test('failed photo audit rolls back reference and removes only the newly uploaded photo', function () {
    Storage::fake('public_media');
    $user = workspaceStudent();
    $this->actingAs($user);
    Livewire::test(Profile::class)->set('photo', UploadedFile::fake()->image('old.jpg'))->call('savePhoto');
    $old = $user->fresh()->avatar_path;
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('Controlled audit failure'));
    try {
        Livewire::test(Profile::class)->set('photo', UploadedFile::fake()->image('new.jpg'))->call('savePhoto');
        $this->fail('Audit failure must abort the mutation.');
    } catch (RuntimeException $e) {
        expect($e->getMessage())->toBe('Controlled audit failure');
    }
    expect($user->fresh()->avatar_path)->toBe($old)->and(Storage::disk('public_media')->allFiles('avatars'))->toBe([$old]);
});

test('Google-only account can request password setup without knowing a random password but cannot bypass two factor confirmation', function () {
    Notification::fake();
    $user = workspaceStudent();
    $user->forceFill(['has_local_password' => false])->save();
    ExternalIdentity::create(['provider' => 'google', 'external_subject' => 'workspace-google', 'user_id' => $user->id, 'created_by' => $user->id]);
    $this->actingAs($user)->get(route('security.edit'))->assertOk()->assertSee('Buat kata sandi')->assertDontSee('account-current-password');
    Livewire::test(Security::class)->call('sendPasswordSetup')->assertHasNoErrors();
    Notification::assertSentTo($user, ResetPassword::class);
    Livewire::test(Security::class)->call('enable')->assertStatus(423);
    app(ResetUserPassword::class)->reset($user, ['password' => 'controlled-new-password', 'password_confirmation' => 'controlled-new-password']);
    expect($user->fresh()->has_local_password)->toBeTrue()->and(Hash::check('controlled-new-password', $user->fresh()->password))->toBeTrue();
});

test('existing linked Google accounts can use reset without guessing whether their legacy password was random', function () {
    $user = workspaceStudent();
    ExternalIdentity::create(['provider' => 'google', 'external_subject' => 'legacy-google', 'user_id' => $user->id, 'created_by' => $user->id]);
    $this->actingAs($user)->get(route('security.edit'))->assertOk()->assertSee('Kirim tautan pengaturan kata sandi')->assertDontSee('wire:click="enable"', false);
    Livewire::test(Security::class)->call('disable')->assertStatus(423);
});

test('service opt-in profile requirement blocks direct sends and existing drafts but preserves other service configuration', function () {
    $user = User::factory()->create()->assignRole('mahasiswa');
    $service = ServiceType::factory()->create(['requires_complete_profile' => true]);
    ServiceWorkflowStep::factory()->create(['service_type_id' => $service->id, 'step_order' => 1, 'role_key' => 'super_admin']);
    $this->actingAs($user)->get(route('submissions.create', ['service_type_id' => $service->id]))->assertRedirect(route('profile.edit'));
    expect(fn () => app(CreateSubmissionAction::class)->execute($service, ['title' => 'Controlled request'], [], $user, true))->toThrow(ValidationException::class);
    $draft = app(CreateSubmissionAction::class)->execute($service, ['title' => 'Controlled draft'], [], $user, false);
    expect(fn () => app(SubmitSubmissionAction::class)->execute($draft, $user))->toThrow(ValidationException::class);
    $user->forceFill(['nim' => '20269999', 'phone' => '081234567890', 'study_program' => 'Prodi pemohon', 'entry_year' => 2026])->save();
    app(SubmitSubmissionAction::class)->execute($draft, $user);
    expect($draft->fresh()->status)->toBe('SUBMITTED');
    $ordinary = ServiceType::factory()->create();
    expect($ordinary->fresh()->requires_complete_profile)->toBeFalse();
});
