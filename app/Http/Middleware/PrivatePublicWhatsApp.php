<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PrivatePublicWhatsApp
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($request->attributes->get('public_whatsapp_rendered')) {
            $response->setVary('Cookie', false);
            if ($request->user()) {
                $response->headers->set('Cache-Control', 'private, no-store');
            }
        }

        return $response;
    }
}
