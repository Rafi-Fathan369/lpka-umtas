<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateGoogleTwoFactorChallenge
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('login.store')) {
            // A new local-password login replaces any abandoned Google challenge.
            $request->session()->forget('google.challenge');
        }
        if ($request->routeIs('two-factor.login', 'two-factor.login.store') && $request->session()->has('google.challenge')) {
            $challenge = $request->session()->get('google.challenge');
            $user = is_array($challenge) && is_int($challenge['user_id'] ?? null) ? User::find($challenge['user_id']) : null;
            if (! $user instanceof User || ! $user->canAccessApplication() || ($challenge['expires_at'] ?? 0) <= now()->timestamp
                || $request->session()->get('login.id') !== $user->id) {
                $request->session()->forget(['google.challenge', 'login.id', 'login.remember']);

                return to_route('login')->withErrors(['google' => 'Sesi Google berakhir atau akun tidak tersedia. Silakan masuk kembali.']);
            }
            $response = $next($request);
            if ($request->user()) {
                $request->session()->forget('google.challenge');
            }

            return $response;
        }

        return $next($request);
    }
}
