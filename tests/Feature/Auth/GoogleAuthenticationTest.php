<?php

use App\Livewire\Settings\Profile;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\ExternalIdentity;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;

beforeEach(function () {
    config(['services.google.client_id' => 'test-google-client', 'services.google.client_secret' => 'test-google-secret',
        'services.google.redirect' => 'http://localhost:8000/auth/google/callback']);
});

function googleRemote(array $attributes = []): MockHandler
{
    $mock = new MockHandler([
        new Response(200, ['Content-Type' => 'application/json'], json_encode(['access_token' => 'test-access-token', 'token_type' => 'Bearer', 'expires_in' => 3600])),
        new Response(200, ['Content-Type' => 'application/json'], json_encode($attributes + ['sub' => 'google-subject-123', 'email' => 'google-student@example.com', 'email_verified' => true, 'name' => 'Mahasiswa Google'])),
    ]);
    config(['services.google.guzzle.handler' => HandlerStack::create($mock)]);

    return $mock;
}

function googleStart(object $test): string
{
    $response = $test->get(route('google.redirect'))->assertRedirect();
    parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $params);

    return $params['state'];
}

function googleCallback(object $test, string $state)
{
    return $test->get(route('google.callback', ['state' => $state, 'code' => 'test-authorization-code']));
}

test('Google buttons are real routes on login and registration and disappear when not configured', function () {
    foreach (['login', 'register'] as $screen) {
        $this->get(route($screen))->assertOk()->assertSee('Masuk dengan Google')->assertSee(route('google.redirect'), false)->assertDontSee('test-google-secret');
    }
    config(['services.google.client_secret' => null]);
    $this->get(route('login'))->assertOk()->assertDontSee('data-google-login', false);
    $this->get(route('google.redirect'))->assertRedirect(route('login'))->assertSessionHasErrors('google');
});

test('real Socialite redirect and token exchange use state PKCE configured callback and minimal scopes', function () {
    $mock = googleRemote();
    $history = [];
    $stack = HandlerStack::create($mock);
    $stack->push(Middleware::history($history));
    config(['services.google.guzzle.handler' => $stack]);
    $response = $this->get(route('google.redirect'))->assertRedirect()->assertHeader('Referrer-Policy', 'no-referrer');
    parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $params);
    $verifier = session('code_verifier');
    expect($params['client_id'])->toBe('test-google-client')
        ->and($params['redirect_uri'])->toBe('http://localhost:8000/auth/google/callback')
        ->and($params['prompt'])->toBe('select_account')->and($params['code_challenge_method'])->toBe('S256')
        ->and($params['code_challenge'])->toBe(rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='))
        ->and(explode(' ', $params['scope']))->toEqualCanonicalizing(['openid', 'email', 'profile']);
    googleCallback($this, $params['state'])->assertRedirect(route('profile.edit'));
    expect($history)->toHaveCount(2);
    parse_str((string) $history[0]['request']->getBody(), $tokenFields);
    expect($tokenFields['code_verifier'])->toBe($verifier)->and($tokenFields['redirect_uri'])->toBe('http://localhost:8000/auth/google/callback');
    expect(session()->has('state'))->toBeFalse()->and(session()->has('code_verifier'))->toBeFalse();
});

test('a Herd or loopback alias starts Google on the callback origin before creating an OAuth transaction', function (string $origin) {
    googleRemote();
    $this->get($origin.'/auth/google?next=https://untrusted.example&state=untrusted')
        ->assertRedirect('http://localhost:8000/auth/google')->assertHeader('Referrer-Policy', 'no-referrer');
    expect(session()->has('google.oauth'))->toBeFalse()
        ->and(session()->has('state'))->toBeFalse()->and(session()->has('code_verifier'))->toBeFalse();
    $this->assertGuest();

    $start = $this->get('http://localhost:8000/auth/google')->assertRedirect();
    parse_str(parse_url($start->headers->get('Location'), PHP_URL_QUERY), $params);
    expect(parse_url($start->headers->get('Location'), PHP_URL_HOST))->toBe('accounts.google.com')
        ->and($params['redirect_uri'])->toBe('http://localhost:8000/auth/google/callback')
        ->and($params['state'])->not->toBe('untrusted');
    googleCallback($this, $params['state'])->assertRedirect(route('profile.edit'));
    $this->assertAuthenticated();
})->with(['http://lpka-umtas.test', 'http://127.0.0.1:8000']);

test('account linking on another origin restarts on the authenticated route without transferring proofs', function () {
    $user = User::factory()->create(['email' => 'google-student@example.com'])->assignRole('mahasiswa');
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->get('http://lpka-umtas.test/settings/google/connect')
        ->assertRedirect('http://localhost:8000/settings/google/connect');
    expect(session()->has('google.oauth'))->toBeFalse()->and(session()->has('state'))->toBeFalse()
        ->and(ExternalIdentity::count())->toBe(0);
});

test('an HTTPS canonical callback preserves its trusted host and port and ignores redirect parameters', function () {
    config(['services.google.redirect' => 'https://lpka.example.edu:8443/auth/google/callback']);
    $this->get('http://lpka-umtas.test/auth/google?redirect_uri=https://untrusted.example/callback')
        ->assertRedirect('https://lpka.example.edu:8443/auth/google');
    expect(session()->has('google.oauth'))->toBeFalse()->and(session()->has('state'))->toBeFalse();
});

test('callback origins containing user credentials or a non-web scheme never become redirects', function (string $callback) {
    config(['services.google.redirect' => $callback]);
    $this->get('http://lpka-umtas.test/auth/google')->assertRedirect(route('login'))->assertSessionHasErrors('google');
    expect(session()->has('google.oauth'))->toBeFalse()->and(session()->has('state'))->toBeFalse();
})->with(['https://user:password@example.test/auth/google/callback', 'javascript:alert(1)', '/auth/google/callback']);

test('new verified Google identity registers only a student and never persists provider tokens', function () {
    googleRemote(['role' => 'super_admin', 'division_id' => 42]);
    googleCallback($this, googleStart($this))->assertRedirect(route('profile.edit'));
    $user = User::where('email', 'google-student@example.com')->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->getRoleNames()->all())->toBe(['mahasiswa'])->and($user->division_id)->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeTrue()->and($user->is_active)->toBeTrue()->and($user->nim)->toBeNull()
        ->and($user->password)->not->toBe('test-access-token')->and(ExternalIdentity::count())->toBe(1);
    $mapping = ExternalIdentity::sole();
    expect($mapping->identity_key)->toBe(ExternalIdentity::keyFor('google', 'google-subject-123'))
        ->and($mapping->getAttributes())->not->toHaveKeys(['access_token', 'refresh_token'])
        ->and(session()->all())->not->toHaveKeys(['access_token', 'refresh_token']);
});

test('mapped Google identity signs in by subject without rewriting name email password or roles', function (string $role) {
    $user = User::factory()->create(['nim' => '20260001', 'division_id' => $role === 'kepala_bagian' ? Division::factory()->create()->id : null])->assignRole($role);
    ExternalIdentity::create(['provider' => 'google', 'external_subject' => 'google-subject-123', 'user_id' => $user->id]);
    $before = $user->fresh()->getAttributes();
    googleRemote(['email' => 'changed-google-email@example.com']);
    googleCallback($this, googleStart($this))->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->getAttributes())->toBe($before)->and($user->fresh()->getRoleNames()->all())->toBe([$role]);
    $this->get(route('dashboard'))->assertOk();
})->with(['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka']);

test('matching local email requires local login password confirmation and explicit POST consent', function () {
    $user = User::factory()->create(['email' => 'google-student@example.com'])->assignRole('super_admin');
    $before = $user->fresh()->getAttributes();
    googleRemote();
    googleCallback($this, googleStart($this))->assertRedirect(route('login'));
    $this->assertGuest();
    expect(ExternalIdentity::count())->toBe(0)->and(session('url.intended'))->toBe(route('google.link'));
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('google.link'));
    $this->get(route('google.link'))->assertRedirect(route('password.confirm'));
    expect(ExternalIdentity::count())->toBe(0);
    $this->post(route('password.confirm.store'), ['password' => 'password'])->assertRedirect(route('google.link'));
    $this->get(route('google.link'))->assertOk()->assertSee('Setujui penautan Google');
    expect(ExternalIdentity::count())->toBe(0);
    $this->post(route('google.link.store'), ['user_id' => 999, 'role' => 'mahasiswa'])->assertRedirect(route('dashboard'));
    expect(ExternalIdentity::sole()->user_id)->toBe($user->id)->and($user->fresh()->getRoleNames()->all())->toBe(['super_admin'])
        ->and($user->fresh()->getAttributes())->toBe($before)->and(session()->has('google.pending_link'))->toBeFalse();
    expect(AuditLog::where('event', 'EXTERNAL_IDENTITY_LINKED')->count())->toBe(1);
});

test('authenticated self linking requires password confirmation Google proof and same email', function () {
    $user = User::factory()->create(['email' => 'google-student@example.com'])->assignRole('mahasiswa');
    $this->actingAs($user)->get(route('google.connect'))->assertRedirect(route('password.confirm'));
    googleRemote();
    $response = $this->withSession(['auth.password_confirmed_at' => time()])->get(route('google.connect'))->assertRedirect();
    $state = session('state');
    googleCallback($this, $state)->assertRedirect(route('google.link'));
    expect(ExternalIdentity::count())->toBe(0);
    $this->get(route('google.link'))->assertOk();
    $this->post(route('google.link.store'))->assertRedirect(route('profile.edit'));
    expect(ExternalIdentity::sole()->user_id)->toBe($user->id);
});

test('a different local account cannot consume another users pending Google link', function () {
    $target = User::factory()->create(['email' => 'google-student@example.com'])->assignRole('mahasiswa');
    googleRemote();
    googleCallback($this, googleStart($this));
    $other = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($other)->withSession(['auth.password_confirmed_at' => time()])->post(route('google.link.store'))->assertRedirect(route('profile.edit'))->assertSessionHasErrors('google');
    expect(ExternalIdentity::count())->toBe(0)->and($target->fresh()->externalIdentities()->count())->toBe(0);
});

test('invalid missing replayed or expired state fails before any token request', function (string $scenario) {
    $mock = googleRemote();
    $state = googleStart($this);
    if ($scenario === 'expired') {
        $this->travel(11)->minutes();
    } elseif ($scenario === 'missing-session') {
        session()->forget('state');
    } elseif ($scenario === 'missing-transaction') {
        session()->forget('google.oauth');
    } else {
        $state = 'attacker-state';
    }
    googleCallback($this, $state)->assertRedirect(route('login'))->assertSessionHasErrors('google');
    $this->assertGuest();
    expect($mock->count())->toBe(2)->and(User::count())->toBe(0)->and(ExternalIdentity::count())->toBe(0);
})->with(['mismatch', 'expired', 'missing-session', 'missing-transaction']);

test('successful callback cannot be replayed after logout or duplicated into another account', function () {
    googleRemote();
    $state = googleStart($this);
    googleCallback($this, $state)->assertRedirect(route('profile.edit'));
    Auth::logout();
    $mock = googleRemote();
    googleCallback($this, $state)->assertRedirect(route('login'));
    expect($mock->count())->toBe(2)->and(User::count())->toBe(1)->and(ExternalIdentity::count())->toBe(1);
    $this->assertGuest();
});

test('Google cancellation is controlled and never creates or authenticates an account', function () {
    $state = googleStart($this);
    $this->get(route('google.callback', ['state' => $state, 'error' => 'access_denied']))->assertRedirect(route('login'))->assertSessionHasErrors('google');
    expect(User::count())->toBe(0)->and(ExternalIdentity::count())->toBe(0)->and(session()->has('google.oauth'))->toBeFalse();
});

test('unverified or malformed remote identities cannot register', function (array $attributes) {
    googleRemote($attributes);
    googleCallback($this, googleStart($this))->assertRedirect(route('login'))->assertSessionHasErrors('google');
    expect(User::count())->toBe(0)->and(ExternalIdentity::count())->toBe(0);
    $this->assertGuest();
})->with(['unverified' => [['email_verified' => false]], 'string flag' => [['email_verified' => 'true']], 'bad email' => [['email' => 'bad']], 'empty subject' => [['sub' => '']], 'missing subject' => [['sub' => null]]]);

test('inactive deleted and inactive-division mapped users cannot sign in', function (string $state) {
    $user = User::factory()->create()->assignRole('mahasiswa');
    if ($state === 'division') {
        $division = Division::factory()->create();
        $user->update(['division_id' => $division->id]);
        $user->syncRoles(['kepala_bagian']);
        $division->update(['is_active' => false]);
    } elseif ($state === 'deleted') {
        $user->delete();
    } else {
        $user->update(['is_active' => false]);
    }
    ExternalIdentity::create(['provider' => 'google', 'external_subject' => 'google-subject-123', 'user_id' => $user->id]);
    googleRemote();
    googleCallback($this, googleStart($this))->assertRedirect(route('login'))->assertSessionHasErrors('google');
    $this->assertGuest();
    expect(User::withTrashed()->count())->toBe(1)->and(ExternalIdentity::count())->toBe(1);
})->with(['inactive', 'deleted', 'division']);

test('two factor remains mandatory after Google and disabled accounts cannot finish a pending challenge', function () {
    $user = User::factory()->withTwoFactor()->create(['nim' => '20260002'])->assignRole('mahasiswa');
    ExternalIdentity::create(['provider' => 'google', 'external_subject' => 'google-subject-123', 'user_id' => $user->id]);
    googleRemote();
    googleCallback($this, googleStart($this))->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
    expect(session('login.id'))->toBe($user->id);
    $user->update(['is_active' => false]);
    $this->post(route('two-factor.login.store'), ['code' => '123456'])->assertRedirect(route('login'));
    $this->assertGuest();
    expect(session()->has('login.id'))->toBeFalse();
});

test('valid Fortify second factor completes Google login and retains the role dashboard', function () {
    $user = User::factory()->withTwoFactor()->create(['nim' => '20260002'])->assignRole('mahasiswa');
    ExternalIdentity::create(['provider' => 'google', 'external_subject' => 'google-subject-123', 'user_id' => $user->id]);
    googleRemote();
    googleCallback($this, googleStart($this))->assertRedirect(route('two-factor.login'));
    $this->mock(TwoFactorAuthenticationProvider::class)->shouldReceive('verify')->once()->with(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), '123456')->andReturn(true);
    $this->post(route('two-factor.login.store'), ['code' => '123456'])->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    expect(session()->has('google.challenge'))->toBeFalse();
});

test('Google students can complete NIM through the existing profile without altering roles', function () {
    googleRemote();
    googleCallback($this, googleStart($this));
    $user = Auth::user();
    Livewire::test(Profile::class)->set('nim', '')->call('updateProfileInformation')->assertHasErrors('nim');
    Livewire::test(Profile::class)->set('nim', '202612345')->set('phone', '081234567890')->set('study_program', 'Prodi sesuai data pemohon')->set('entry_year', '2026')->call('updateProfileInformation')->assertHasNoErrors();
    expect($user->fresh()->nim)->toBe('202612345')->and($user->fresh()->getRoleNames()->all())->toBe(['mahasiswa']);
});

test('provider error bodies are not reflected in responses logs or stored accounts', function () {
    $mock = new MockHandler([new Response(400, [], '{"error":"invalid_grant","secret":"PROVIDER_PRIVATE_TOKEN"}')]);
    config(['services.google.guzzle.handler' => HandlerStack::create($mock)]);
    Log::spy();
    googleCallback($this, googleStart($this))->assertRedirect(route('login'))->assertSessionHasErrors('google');
    Log::shouldHaveReceived('warning')->once()->with('GOOGLE_AUTH_FAILED', Mockery::on(fn ($context) => count($context) === 2 && isset($context['exception_type']) && $context['oauth_error'] === 'invalid_grant' && ! str_contains(json_encode($context), 'PROVIDER_PRIVATE_TOKEN')));
    expect(User::count())->toBe(0)->and(ExternalIdentity::count())->toBe(0);
});

test('expired pending links and explicit cancellation leave the local identity unchanged', function (string $operation) {
    $user = User::factory()->create(['email' => 'google-student@example.com'])->assignRole('mahasiswa');
    googleRemote();
    googleCallback($this, googleStart($this));
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    if ($operation === 'expire') {
        $this->travel(11)->minutes();
        $this->post(route('google.link.store'))->assertRedirect(route('profile.edit'))->assertSessionHasErrors('google');
    } else {
        $this->post(route('google.link.cancel'))->assertRedirect(route('profile.edit'));
        $this->post(route('google.link.store'))->assertSessionHasErrors('google');
    }
    expect(ExternalIdentity::count())->toBe(0)->and(session()->has('google.pending_link'))->toBeFalse();
})->with(['expire', 'cancel']);

test('registration failure rolls back the new user role and external identity', function () {
    googleRemote();
    $real = new AuditRecorder;
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andReturnUsing(function ($event, ...$arguments) use ($real) {
        if ($event === 'EXTERNAL_IDENTITY_LINKED') {
            throw new RuntimeException('Audited write unavailable');
        }

        return $real->record($event, ...$arguments);
    });
    googleCallback($this, googleStart($this))->assertRedirect(route('login'))->assertSessionHasErrors('google');
    expect(User::count())->toBe(0)->and(ExternalIdentity::count())->toBe(0);
    $this->assertGuest();
});

test('expired Google two factor proof cannot complete a login', function () {
    $user = User::factory()->withTwoFactor()->create(['nim' => '20260002'])->assignRole('mahasiswa');
    ExternalIdentity::create(['provider' => 'google', 'external_subject' => 'google-subject-123', 'user_id' => $user->id]);
    googleRemote();
    googleCallback($this, googleStart($this))->assertRedirect(route('two-factor.login'));
    $this->travel(11)->minutes();
    $this->post(route('two-factor.login.store'), ['code' => '123456'])->assertRedirect(route('login'));
    $this->assertGuest();
});

test('abandoned Google two factor challenge cannot block an ordinary password login', function () {
    $user = User::factory()->withTwoFactor()->create()->assignRole('mahasiswa');
    $other = User::factory()->withTwoFactor()->create()->assignRole('super_admin');
    $this->withSession(['google.challenge' => ['user_id' => $user->id, 'expires_at' => time() - 1], 'login.id' => $user->id]);
    $this->post(route('login.store'), ['email' => $other->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));
    expect(session()->has('google.challenge'))->toBeFalse()->and(session('login.id'))->toBe($other->id);
    $this->get(route('two-factor.login'))->assertOk();
});

test('failed login auditing cannot leave a partially authenticated Google session', function () {
    googleRemote();
    $real = new AuditRecorder;
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andReturnUsing(function ($event, ...$arguments) use ($real) {
        if ($event === 'LOGIN') {
            throw new RuntimeException('Login audit unavailable');
        }

        return $real->record($event, ...$arguments);
    });
    googleCallback($this, googleStart($this))->assertRedirect(route('login'))->assertSessionHasErrors('google');
    $this->assertGuest();
    expect(session()->has('login.id'))->toBeFalse()->and(session()->has('google.challenge'))->toBeFalse();
});

test('rejected client credentials produce a configuration error without leaking Google response details', function () {
    $mock = new MockHandler([new Response(401, [], '{"error":"invalid_client","error_description":"PRIVATE_SECRET_DETAILS"}')]);
    config(['services.google.guzzle.handler' => HandlerStack::create($mock)]);
    Log::spy();
    googleCallback($this, googleStart($this))->assertRedirect(route('login'));
    $this->get(route('login'))->assertOk()->assertSee('Google menolak kredensial aplikasi')->assertDontSee('PRIVATE_SECRET_DETAILS')->assertDontSee('test-google-secret');
    Log::shouldHaveReceived('warning')->once()->with('GOOGLE_AUTH_FAILED', Mockery::on(fn ($context) => ($context['oauth_error'] ?? null) === 'invalid_client' && ! str_contains(json_encode($context), 'PRIVATE_SECRET_DETAILS')));
    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('arbitrary provider errors cannot become log data or user-facing messages', function () {
    $mock = new MockHandler([new Response(401, [], '{"error":"PRIVATE_SECRET_DETAILS"}')]);
    config(['services.google.guzzle.handler' => HandlerStack::create($mock)]);
    Log::spy();
    googleCallback($this, googleStart($this));
    $this->get(route('login'))->assertOk()->assertDontSee('PRIVATE_SECRET_DETAILS');
    Log::shouldHaveReceived('warning')->once()->with('GOOGLE_AUTH_FAILED', Mockery::on(fn ($context) => ($context['oauth_error'] ?? null) === 'provider_http_error' && ! str_contains(json_encode($context), 'PRIVATE_SECRET_DETAILS')));
    $this->assertGuest();
});
