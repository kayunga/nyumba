<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecureHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        // Local dev/preview embeds the app in a cross-origin frame; only restrict framing outside local.
        if (! app()->isLocal()) {
            $response->headers->set('X-Frame-Options', 'DENY');
        }

        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=()');
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        return $response;
    }
}
