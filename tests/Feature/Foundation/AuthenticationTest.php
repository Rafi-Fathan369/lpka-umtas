<?php

use App\Models\Division;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;

test('all four roles can authenticate through the existing fortify login', function (string $role) {
    $user = User::factory()->create([
        'division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null,
    ])->assignRole($role);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasNoErrors()->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
})->with(['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka']);

test('inactive accounts cannot log in or start a two factor challenge', function (bool $twoFactor) {
    $factory = User::factory();
    $user = ($twoFactor ? $factory->withTwoFactor() : $factory)->create(['is_active' => false]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
    expect(session('login.id'))->toBeNull();
})->with([false, true]);

test('session and remember-token retrieval reject inactive accounts', function () {
    $user = User::factory()->create(['is_active' => false, 'remember_token' => 'remember-token']);
    $provider = Auth::guard('web')->getProvider();

    expect($provider->retrieveById($user->id))->toBeNull()
        ->and($provider->retrieveByToken($user->id, 'remember-token'))->toBeNull();
});

test('passkey login keeps fortify support while denying inactive accounts', function (bool $active) {
    $user = User::factory()->create(['is_active' => $active]);
    $passkey = new Passkey;
    $passkey->setRelation('user', $user);

    expect(Passkeys::allowsLogin(request(), $passkey))->toBe($active)
        ->and($user)->toBeInstanceOf(PasskeyUser::class);
})->with([false, true]);

test('public registration ignores privileged fields and assigns only mahasiswa', function () {
    $this->post(route('register.store'), [
        'name' => 'Mahasiswa',
        'email' => 'student@lpka.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'super_admin',
        'division_id' => Division::factory()->create()->id,
        'is_active' => false,
    ])->assertSessionHasNoErrors();

    $user = User::where('email', 'student@lpka.test')->firstOrFail();
    expect($user->getRoleNames()->all())->toBe(['mahasiswa'])
        ->and($user->division_id)->toBeNull()->and($user->is_active)->toBeTrue();
});
