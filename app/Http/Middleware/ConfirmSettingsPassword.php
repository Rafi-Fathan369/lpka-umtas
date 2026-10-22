<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Http\Request;

class ConfirmSettingsPassword extends RequirePassword
{
    /** @param Request $request
     * @param  string|null  $redirectToRoute
     * @param  string|int|null  $passwordTimeoutSeconds
     */
    public function handle($request, Closure $next, $redirectToRoute = null, $passwordTimeoutSeconds = null): mixed
    {
        $user = $request->user();
        // Linked accounts may reach password setup without guessing a legacy random password.
        if ($user instanceof User && $user->hasVerifiedEmail() && $user->externalIdentities()->where('provider', 'google')->exists()) {
            $request->session()->put('url.intended', route('security.edit'));

            return $next($request);
        }

        return parent::handle($request, $next, $redirectToRoute, $passwordTimeoutSeconds);
    }
}
