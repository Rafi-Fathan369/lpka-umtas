<?php

use App\Livewire\Settings\Profile;
use App\Models\Division;
use App\Models\User;
use App\Services\Integrations\GoogleOAuth;
use Illuminate\Support\HtmlString;
use Laravel\Fortify\Features;
use Livewire\Livewire;

function accountDesignDom(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

function assertAccountInput(DOMXPath $dom, string $id, string $autocomplete): void
{
    $input = $dom->query('//input[@id="'.$id.'"]')->item(0);
    expect($input)->not->toBeNull()
        ->and($input->getAttribute('autocomplete'))->toBe($autocomplete)
        ->and($dom->query('//label[@for="'.$id.'"]')->length)->toBe(1);
    foreach (explode(' ', $input->getAttribute('aria-describedby')) as $reference) {
        expect($reference)->not->toBe('')
            ->and($dom->query('//*[@id="'.$reference.'"]')->length)->toBe(1);
    }
}

function assertInstitutionalAccountShell(DOMXPath $dom): void
{
    expect($dom->query('//body[contains(@class,"auth-site")]')->length)->toBe(1)
        ->and($dom->query('//main[@id="account-content"][@tabindex="-1"]')->length)->toBe(1)
        ->and($dom->query('//a[@href="#account-content"]')->length)->toBe(1)
        ->and($dom->query('//h1')->length)->toBe(1)
        ->and($dom->query('//img[@src="'.asset('images/branding/lpka-logo.png').'"][@width="1881"][@height="1881"][@alt]')->length)->toBe(1)
        ->and($dom->query('//nav[@aria-label="Navigasi akun"]//a[@data-website-return][@href="'.route('home').'"]')->length)->toBe(1)
        ->and($dom->query('//*[@data-flux-main or @data-flux-sidebar]')->length)->toBe(0);
    expect($dom->query('//title')->item(0)->textContent)->not->toContain('Laravel');
}

test('guest account forms use official institutional chrome accessible fields and existing endpoints', function (string $screen, string $action, string $field, string $autocomplete) {
    $response = $this->get(route($screen))->assertOk();
    $dom = accountDesignDom($response->getContent());
    assertInstitutionalAccountShell($dom);
    assertAccountInput($dom, $field, $autocomplete);
    expect($dom->query('//form[@method="POST"][@action="'.route($action).'"]/input[@name="_token"]')->length)->toBe(1);
    $response->assertSee('Lembaga Pengembangan Kemahasiswaan dan Alumni')->assertSee('Universitas Muhammadiyah Tasikmalaya');
    if (in_array($screen, ['login', 'register'], true) && app(GoogleOAuth::class)->configured()) {
        $response->assertSee('Masuk dengan Google')->assertSee(route('google.redirect'), false);
    } else {
        $response->assertDontSee('data-google-login', false);
    }
})->with([
    ['login', 'login.store', 'login-email', 'email'],
    ['register', 'register.store', 'register-name', 'name'],
    ['password.request', 'password.email', 'recovery-email', 'email'],
]);

test('login offers Google and password without passkey controls while retaining recovery and registration', function () {
    config([
        'services.google.client_id' => 'login-design-client',
        'services.google.client_secret' => 'login-design-secret',
        'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
    ]);
    $response = $this->get(route('login'))->assertOk()->assertSee('Masuk ke LPKA');
    $dom = accountDesignDom($response->getContent());
    assertAccountInput($dom, 'login-password', 'current-password');
    expect($dom->query('//*[@data-flux-checkbox][@name="remember"]')->length)->toBe(1)
        ->and($dom->query('//a[@href="'.route('password.request').'"]')->length)->toBe(1)
        ->and($dom->query('//a[@href="'.route('register').'"]')->length)->toBe(1)
        ->and($dom->query('//button[@aria-label="Toggle password visibility"]')->length)->toBe(1);
    $response->assertSee(route('google.redirect'), false)
        ->assertSee('Masuk dengan Google')
        ->assertSee(route('login.store'), false)
        ->assertDontSee(route('passkey.login-options'), false)
        ->assertDontSee('Masuk dengan passkey');
});

test('public registration preserves its exact fields without a privilege selector', function () {
    $response = $this->get(route('register'))->assertOk();
    $dom = accountDesignDom($response->getContent());
    assertAccountInput($dom, 'register-email', 'email');
    assertAccountInput($dom, 'register-password', 'new-password');
    assertAccountInput($dom, 'register-password-confirmation', 'new-password');
    expect($dom->query('//form//input[@name]')->length)->toBe(5)
        ->and($dom->query('//form//input[@name="role" or @name="division_id" or @name="permission"]')->length)->toBe(0);
    $response->assertSee('passwordrules=', false);
});

test('disabled authentication features do not leave unsupported login actions', function () {
    config(['fortify.features' => []]);
    $response = $this->get(route('login'))->assertOk();
    $dom = accountDesignDom($response->getContent());
    expect($dom->query('//a[@href="'.route('register').'"]')->length)->toBe(0)
        ->and($dom->query('//a[@href="'.route('password.request').'"]')->length)->toBe(0);
    $response->assertDontSee(route('passkey.login-options'), false)->assertDontSee('Masuk dengan passkey');
    expect(Features::canManagePasskeys())->toBeFalse();
});

test('disabled security features retain password settings without unsupported controls', function () {
    config(['fortify.features' => []]);
    $actor = User::factory()->create()->assignRole('mahasiswa');
    $response = $this->actingAs($actor)->withSession(['auth.password_confirmed_at' => time()])->get(route('security.edit'))->assertOk();
    $dom = accountDesignDom($response->getContent());
    assertAccountInput($dom, 'account-current-password', 'current-password');
    $response->assertDontSee('passkey-name')->assertDontSee('wire:click="enable"', false);
});

test('livewire profile validation keeps field errors associated and saved data intact', function () {
    $actor = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($actor);
    $component = Livewire::test(Profile::class)->set('email', 'invalid-address')->call('updateProfileInformation')->assertHasErrors('email');
    $dom = accountDesignDom($component->html());
    assertAccountInput($dom, 'profile-email', 'email');
    expect($dom->query('//input[@id="profile-email"][@aria-invalid="true"]')->length)->toBe(1)
        ->and(trim($dom->query('//*[@id="profile-email-error"]')->item(0)->textContent))->not->toBe('')
        ->and($actor->fresh()->email)->toBe($actor->email);
});

test('reset view preserves the token and email only in their intended controls', function () {
    $token = 'controlled-reset-view-token';
    $email = 'controlled@example.com';
    $response = $this->get(route('password.reset', ['token' => $token, 'email' => $email]))->assertOk();
    $dom = accountDesignDom($response->getContent());
    assertInstitutionalAccountShell($dom);
    assertAccountInput($dom, 'reset-email', 'email');
    assertAccountInput($dom, 'reset-password', 'new-password');
    assertAccountInput($dom, 'reset-password-confirmation', 'new-password');
    expect($dom->query('//form[@action="'.route('password.update').'"]//input[@name="token"][@type="hidden"][@value="'.$token.'"]')->length)->toBe(1)
        ->and($dom->query('//input[@id="reset-email"][@value="'.$email.'"]')->length)->toBe(1)
        ->and($dom->query('//main//p[contains(.,"'.$token.'")]')->length)->toBe(0);
});

test('verification view retains csrf resend logout and the unverified account boundary', function () {
    $actor = User::factory()->unverified()->create()->assignRole('mahasiswa');
    $response = $this->actingAs($actor)->withSession(['status' => 'verification-link-sent'])->get(route('verification.notice'))->assertOk();
    $dom = accountDesignDom($response->getContent());
    assertInstitutionalAccountShell($dom);
    foreach (['verification.send', 'logout'] as $action) {
        expect($dom->query('//form[@method="POST"][@action="'.route($action).'"]/input[@name="_token"]')->length)->toBe(1);
    }
    expect($dom->query('//*[@role="status"][@aria-live="polite"]')->length)->toBe(1)
        ->and($dom->query('//nav[@aria-label="Navigasi akun"]//a[@href="'.route('dashboard').'"]')->length)->toBe(0);
    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

test('password confirmation retains both actual authentication choices', function () {
    $actor = User::factory()->create()->assignRole('mahasiswa');
    $response = $this->actingAs($actor)->get(route('password.confirm'))->assertOk();
    $dom = accountDesignDom($response->getContent());
    assertInstitutionalAccountShell($dom);
    assertAccountInput($dom, 'confirm-password', 'current-password');
    expect($dom->query('//form[@action="'.route('password.confirm.store').'"]/input[@name="_token"]')->length)->toBe(1);
    $response->assertSee(route('passkey.confirm-options'), false)->assertSee(route('passkey.confirm'), false);
});

test('two factor challenge retains its real session and accessible recovery switch and errors', function () {
    $actor = User::factory()->withTwoFactor()->create();
    $this->post(route('login.store'), ['email' => $actor->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));
    $response = $this->get(route('two-factor.login'))->assertOk();
    $dom = accountDesignDom($response->getContent());
    assertInstitutionalAccountShell($dom);
    assertAccountInput($dom, 'challenge-recovery-code', 'one-time-code');
    expect($dom->query('//button[@type="button"][@aria-controls="auth-recovery-input"]')->length)->toBe(1)
        ->and($dom->query('//form[@action="'.route('two-factor.login.store').'"]/input[@name="_token"]')->length)->toBe(1);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'invalid-controlled-code'])->assertRedirect();
    $errors = accountDesignDom($this->get(route('two-factor.login'))->assertOk()->getContent());
    expect($errors->query('//input[@id="challenge-recovery-code"][@aria-invalid="true"]')->length)->toBe(1)
        ->and(trim($errors->query('//*[@id="challenge-recovery-code-error"]')->item(0)->textContent))->not->toBe('');
    $this->assertGuest();
});

test('account errors retain messages and explicit field associations without echoing passwords', function (string $screen, string $id, string $field) {
    // Match the application's JSON session error-bag representation before middleware unmarshals it.
    $bag = ['default' => ['format' => ':message', 'messages' => [$field => ['Pesan validasi terkontrol.']]]];
    $response = $this->withSession(['errors' => $bag, '_old_input' => ['email' => 'controlled@example.com', 'password' => 'DO-NOT-RENDER-PASSWORD']])->get(route($screen))->assertOk();
    $dom = accountDesignDom($response->getContent());
    expect($dom->query('//input[@id="'.$id.'"][@aria-invalid="true"]')->length)->toBe(1)
        ->and($dom->query('//*[@id="'.$id.'-error"][@role="alert"]')->item(0)->textContent)->toContain('Pesan validasi terkontrol.');
    $response->assertDontSee('DO-NOT-RENDER-PASSWORD');
})->with([
    ['login', 'login-email', 'email'],
    ['register', 'register-password', 'password'],
    ['password.request', 'recovery-email', 'email'],
]);

test('each role account screen keeps the repaired dashboard shell and contextual settings navigation', function (string $role, string $screen) {
    $division = $role === 'kepala_bagian' ? Division::factory()->create() : null;
    $actor = User::factory()->create(['division_id' => $division?->id])->assignRole($role);
    $this->actingAs($actor)->withSession(['auth.password_confirmed_at' => time()]);
    if ($screen === 'appearance.edit') {
        $this->get(route($screen))->assertRedirect(route('profile.edit'));
        $screen = 'profile.edit';
    }
    $response = $this->get(route($screen))->assertOk();
    $dom = accountDesignDom($response->getContent());
    expect($dom->query('//body[contains(@class,"dashboard-app")]/div[@class="dashboard-shell"]/div[@class="dashboard-workspace"]/main')->length)->toBe(1)
        ->and($dom->query('//*[child::*[@data-flux-main]]')->length)->toBe(0)
        ->and($dom->query('//h1')->length)->toBe(1)
        ->and($dom->query('//a[@data-website-return][@href="'.route('home').'"]')->length)->toBe($role === 'super_admin' ? 1 : 2)
        ->and($dom->query('//nav[@aria-label="Pengaturan akun"]//a[@href="'.route($screen).'"][@data-current]')->length)->toBe(1)
        ->and($dom->query('//form[@action="'.route('logout').'"]/input[@name="_token"]')->length)->toBe(2);
    if ($screen === 'profile.edit') {
        assertAccountInput($dom, 'profile-name', 'name');
        assertAccountInput($dom, 'profile-email', 'email');
        $snapshot = json_decode($dom->query('//*[@*[name()="wire:snapshot"]]')->item(0)->getAttribute('wire:snapshot'), true, flags: JSON_THROW_ON_ERROR);
        expect($dom->query('//input[@id="profile-name"]')->item(0)->getAttribute('wire:model'))->toBe('name')
            ->and($snapshot['data']['name'])->toBe($actor->name)
            ->and($snapshot['data']['email'])->toBe($actor->email);
    } elseif ($screen === 'security.edit') {
        assertAccountInput($dom, 'account-current-password', 'current-password');
        assertAccountInput($dom, 'account-new-password', 'new-password');
        $response->assertSee('passkey-name')->assertSee('wire:click="enable"', false);
    }
    $response->assertDontSee('$flux.appearance', false)->assertDontSee('Ikuti perangkat');
})->with([
    ['mahasiswa', 'profile.edit'], ['mahasiswa', 'security.edit'], ['mahasiswa', 'appearance.edit'],
    ['super_admin', 'profile.edit'], ['super_admin', 'security.edit'], ['super_admin', 'appearance.edit'],
    ['kepala_bagian', 'profile.edit'], ['kepala_bagian', 'security.edit'], ['kepala_bagian', 'appearance.edit'],
    ['kepala_lpka', 'profile.edit'], ['kepala_lpka', 'security.edit'], ['kepala_lpka', 'appearance.edit'],
]);

test('all four roles retain login redirect dashboard public account and logout round trips', function (string $role) {
    $division = $role === 'kepala_bagian' ? Division::factory()->create() : null;
    $actor = User::factory()->create(['division_id' => $division?->id])->assignRole($role);
    $this->actingAs($actor)->get(route('login'))->assertRedirect(route('dashboard'));
    $this->get(route('dashboard'))->assertOk();
    $this->get(route('home'))->assertOk()->assertSee(route('dashboard'));
    $this->get(route('profile.edit'))->assertOk();
    $this->post(route('logout'))->assertRedirect(route('home'));
    $this->get(route('login'))->assertOk();
    $this->assertGuest();
})->with(['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka']);

test('guests cannot reach any account settings screen', function (string $screen) {
    $this->get(route($screen))->assertRedirect(route('login'));
})->with(['profile.edit', 'security.edit', 'appearance.edit']);

test('unverified profile retains resend and verification protected security and appearance', function () {
    $actor = User::factory()->unverified()->create();
    $response = $this->actingAs($actor)->get(route('profile.edit'))->assertOk();
    $dom = accountDesignDom($response->getContent());
    expect($dom->query('//button[@*[name()="wire:click"]="resendVerificationNotification"]')->length)->toBe(1)
        ->and($dom->query('//input[@id="delete-account-password"]')->length)->toBe(0);
    $this->get(route('security.edit'))->assertRedirect(route('verification.notice'));
    $this->get(route('appearance.edit'))->assertRedirect(route('verification.notice'));
});

test('authentication layout aliases share the same institutional shell', function (string $layout) {
    $html = view('layouts.auth.'.$layout, ['title' => 'Controlled view', 'slot' => new HtmlString('<h1>Controlled view</h1>')])->render();
    $dom = accountDesignDom($html);
    assertInstitutionalAccountShell($dom);
})->with(['simple', 'card', 'split']);

test('session feedback is escaped and announced without changing its status value', function () {
    $message = '<script>controlled-status</script>';
    $response = $this->withSession(['status' => $message])->get(route('password.request'))->assertOk();
    $dom = accountDesignDom($response->getContent());
    expect($dom->query('//*[@role="status"][@aria-live="polite"]')->item(0)->textContent)->toContain($message);
    $response->assertSee($message)->assertDontSee($message, false);
});
