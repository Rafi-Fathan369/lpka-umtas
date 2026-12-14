<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Integrations\ResolveGoogleAccountAction;
use App\DTOs\Integrations\GoogleIdentity;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Integrations\GoogleOAuth;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request, GoogleOAuth $google): RedirectResponse
    {
        $request->session()->forget(['google.oauth', 'google.pending_link', 'google.challenge', 'login.id', 'login.remember', 'state', 'code_verifier']);
        if (! $google->configured()) {
            return $this->failure($request);
        }
        try {
            $startUrl = $google->startUrl($request);
            if ($request->url() !== $startUrl) {
                // Do not copy an identity, password confirmation or OAuth proof
                // between hosts. The destination runs its own web middleware.
                return redirect()->away($startUrl);
            }

            $response = $google->provider()->redirect();
            $request->session()->put('google.oauth', ['actor_id' => $request->user()?->getAuthIdentifier(), 'expires_at' => now()->addMinutes(10)->timestamp]);

            return $response;
        } catch (Throwable $exception) {
            return $this->failure($request, $exception);
        }
    }

    public function callback(Request $request, GoogleOAuth $google, ResolveGoogleAccountAction $accounts): Response
    {
        $transaction = $request->session()->pull('google.oauth');
        $state = $request->query('state');
        $expected = $request->session()->get('state');
        if (! is_array($transaction) || ($transaction['expires_at'] ?? 0) <= now()->timestamp
            || ! is_string($state) || ! is_string($expected) || $expected === '' || ! hash_equals($expected, $state)
            || ($transaction['actor_id'] ?? null) !== $request->user()?->getAuthIdentifier()) {
            $request->session()->forget(['state', 'code_verifier']);

            return $this->failure($request);
        }
        if ($request->has('error') || ! is_string($request->query('code')) || $request->query('code') === '') {
            $request->session()->forget(['state', 'code_verifier']);

            return $this->failure($request);
        }
        try {
            // Socialite also checks and consumes state; never use stateless().
            $identity = $google->identity();
            if ($request->user() instanceof User) {
                $this->pendingLink($request, $identity, $request->user());

                return to_route('google.link');
            }
            $result = $accounts->execute($identity);
            if ($result['requires_link']) {
                $this->pendingLink($request, $identity, $result['user']);
                $request->session()->put('url.intended', route('google.link'));

                return to_route('login')->with('status', 'Akun dengan email ini sudah tersedia. Masuk menggunakan akun lokal, konfirmasi kata sandi, lalu setujui penautan Google.');
            }

            return $this->login($request, $result['user']);
        } catch (Throwable $exception) {
            if (($transaction['actor_id'] ?? null) === null) {
                $request->session()->forget(['google.challenge', 'login.id', 'login.remember']);
                if (Auth::guard('web')->check()) {
                    Auth::guard('web')->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }
            }

            return $this->failure($request, $exception);
        } finally {
            $request->session()->forget(['state', 'code_verifier']);
        }
    }

    public function review(Request $request): View|RedirectResponse
    {
        $pending = $this->validPending($request);
        if ($pending === null) {
            return $this->failure($request);
        }

        return view('livewire.auth.google-link', ['googleEmail' => $pending['email']]);
    }

    public function link(Request $request, ResolveGoogleAccountAction $accounts): RedirectResponse
    {
        $pending = $this->validPending($request);
        $request->session()->forget('google.pending_link');
        if ($pending === null) {
            return $this->failure($request);
        }
        try {
            $actor = $request->user();
            abort_unless($actor instanceof User, 403);
            $accounts->link($actor, new GoogleIdentity($pending['subject'], $pending['email'], $pending['name']));

            return to_route($actor->hasRole('mahasiswa') && blank($actor->nim) ? 'profile.edit' : 'dashboard')
                ->with('status', 'Akun Google berhasil ditautkan. Login email dan kata sandi tetap tersedia.');
        } catch (Throwable $exception) {
            return $this->failure($request, $exception);
        }
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget('google.pending_link');

        return to_route('profile.edit')->with('status', 'Penautan Google dibatalkan.');
    }

    private function login(Request $request, User $user): Response
    {
        abort_unless($user->fresh()?->canAccessApplication(), 403);
        $request->session()->forget('auth.password_confirmed_at');
        if ($user->hasRole('mahasiswa') && blank($user->nim)) {
            $request->session()->put('url.intended', route('profile.edit'));
            $request->session()->flash('status', 'Lengkapi NIM pada profil sebelum melanjutkan pengajuan.');
        }
        if (Features::enabled(Features::twoFactorAuthentication()) && filled($user->two_factor_secret)
            && (! Fortify::confirmsTwoFactorAuthentication() || $user->two_factor_confirmed_at !== null)) {
            $request->session()->put(['login.id' => $user->id, 'login.remember' => false,
                'google.challenge' => ['user_id' => $user->id, 'expires_at' => now()->addMinutes(10)->timestamp]]);
            TwoFactorAuthenticationChallenged::dispatch($user);

            return to_route('two-factor.login');
        }
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return app(LoginResponse::class)->toResponse($request);
    }

    private function pendingLink(Request $request, #[\SensitiveParameter] GoogleIdentity $identity, User $user): void
    {
        $request->session()->put('google.pending_link', ['user_id' => $user->id, 'subject' => $identity->subject,
            'email' => $identity->email, 'name' => $identity->name, 'expires_at' => now()->addMinutes(10)->timestamp]);
    }

    /** @return array{user_id: int, subject: string, email: string, name: string, expires_at: int}|null */
    private function validPending(Request $request): ?array
    {
        $pending = $request->session()->get('google.pending_link');
        $user = $request->user();
        if (! is_array($pending) || ! $user instanceof User || ! $user->canAccessApplication()
            || ! is_int($pending['user_id'] ?? null) || ! is_int($pending['expires_at'] ?? null)
            || $pending['user_id'] !== $user->id || $pending['expires_at'] <= now()->timestamp
            || ! is_string($pending['subject'] ?? null) || ! is_string($pending['name'] ?? null)
            || ! is_string($pending['email'] ?? null) || strtolower($user->email) !== $pending['email']) {
            $request->session()->forget('google.pending_link');

            return null;
        }

        return ['user_id' => $user->id, 'subject' => $pending['subject'], 'email' => $pending['email'], 'name' => $pending['name'], 'expires_at' => $pending['expires_at']];
    }

    private function failure(Request $request, ?Throwable $exception = null): RedirectResponse
    {
        $reason = $exception ? app(GoogleOAuth::class)->failureCode($exception) : 'session_expired';
        if ($exception) {
            // Only registered codes are safe; never log provider bodies or descriptions.
            Log::warning('GOOGLE_AUTH_FAILED', ['exception_type' => $exception::class, 'oauth_error' => $reason]);
        }
        $message = match ($reason) {
            'invalid_client' => 'Google menolak kredensial aplikasi. Pengelola perlu memperbarui Client ID atau Client Secret. Login email dan kata sandi tetap tersedia.',
            'invalid_grant', 'session_expired' => 'Sesi atau kode login Google sudah tidak berlaku. Klik Masuk dengan Google untuk memulai lagi dari halaman ini.',
            'provider_unreachable' => 'Google belum dapat dihubungi. Coba lagi atau gunakan email dan kata sandi.',
            'redirect_uri_mismatch' => 'Alamat callback Google belum sesuai dengan konfigurasi aplikasi. Hubungi pengelola atau gunakan email dan kata sandi.',
            default => 'Proses Google belum berhasil. Mulai lagi atau gunakan login email dan kata sandi.',
        };

        return to_route($request->user() ? 'profile.edit' : 'login')
            ->withErrors(['google' => $message]);
    }
}
