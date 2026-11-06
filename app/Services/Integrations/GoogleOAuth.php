<?php

namespace App\Services\Integrations;

use App\DTOs\Integrations\GoogleIdentity;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use RuntimeException;
use Throwable;

class GoogleOAuth
{
    public function failureCode(Throwable $exception): string
    {
        if ($exception instanceof BadResponseException) {
            $data = json_decode((string) $exception->getResponse()->getBody(), true);
            $error = is_array($data) ? ($data['error'] ?? null) : null;

            return in_array($error, ['invalid_client', 'invalid_grant', 'redirect_uri_mismatch', 'access_denied'], true)
                ? $error : 'provider_http_error';
        }
        if ($exception instanceof ConnectException) {
            return 'provider_unreachable';
        }

        return 'internal_error';
    }

    public function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    public function startUrl(Request $request): string
    {
        $callback = parse_url((string) config('services.google.redirect'));
        if (! is_array($callback) || ! isset($callback['scheme'], $callback['host'])
            || ! in_array(strtolower($callback['scheme']), ['http', 'https'], true)
            || isset($callback['user']) || isset($callback['pass'])) {
            throw new RuntimeException('Google callback must use an absolute HTTP or HTTPS URL.');
        }

        $scheme = strtolower($callback['scheme']);
        $origin = $scheme.'://'.strtolower($callback['host']);
        $port = $callback['port'] ?? ($scheme === 'https' ? 443 : 80);
        if ($port !== ($scheme === 'https' ? 443 : 80)) {
            $origin .= ':'.$port;
        }

        // Start and finish OAuth on the same origin so the session cookie, state
        // and PKCE proof belong to the browser that receives the callback.
        return $origin.route($request->routeIs('google.connect') ? 'google.connect' : 'google.redirect', absolute: false);
    }

    public function provider(): GoogleProvider
    {
        if (! $this->configured()) {
            throw new RuntimeException('Google authentication is unavailable.');
        }
        // A fresh provider avoids retaining a prior user's identity in a long-lived process.
        $provider = Socialite::buildProvider(GoogleProvider::class, config('services.google'));
        if (! $provider instanceof GoogleProvider) {
            throw new RuntimeException('Unexpected Google authentication provider.');
        }
        $provider->setScopes(['openid', 'email', 'profile'])->enablePKCE()->with(['prompt' => 'select_account']);

        return $provider;
    }

    public function identity(): GoogleIdentity
    {
        $remote = $this->provider()->user();
        if (! $remote instanceof SocialiteUser) {
            throw new RuntimeException('Unexpected Google identity response.');
        }
        $raw = $remote->getRaw();
        $subject = $raw['sub'] ?? null;
        $email = $raw['email'] ?? null;
        $name = $raw['name'] ?? null;
        if (($raw['email_verified'] ?? null) !== true || ! is_string($subject) || ! is_string($email)) {
            throw new RuntimeException('Google did not provide a verified identity.');
        }

        return new GoogleIdentity($subject, Str::lower($email), is_string($name) && filled($name) ? $name : 'Mahasiswa');
    }
}
