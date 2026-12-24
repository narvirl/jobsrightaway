<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells browsers to stay on HTTPS, not to guess file types and not to show the site inside other sites.
 */
class AddSecurityHeaders
{
    /** 30 days: long enough to protect returning visitors, short enough to undo. */
    private const HTTPS_ONLY_SECONDS = 2592000;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.self::HTTPS_ONLY_SECONDS);
        }

        header_remove('X-Powered-By');

        return $response;
    }
}
