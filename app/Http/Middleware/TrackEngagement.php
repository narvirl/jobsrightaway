<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Counts page views and time on site per session; stored with each completed profile.
 */
class TrackEngagement
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->ajax() && $request->hasSession()) {
            $session = $request->session();
            if (! $session->has('engagement.started_at')) {
                $session->put('engagement.started_at', now()->timestamp);
            }
            $session->put('engagement.pages', (int) $session->get('engagement.pages', 0) + 1);
        }

        return $next($request);
    }
}
