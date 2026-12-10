<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the admin subdomain admin-only: public pages requested there are sent to the main
 * site, and crawlers are told not to index it.
 */
class RedirectAdminHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $adminDomain = config('app.admin_domain');

        if (! $adminDomain || $request->getHost() !== $adminDomain || ! $request->isMethod('GET')) {
            return $next($request);
        }

        if ($request->routeIs('robots')) {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        if ($request->routeIs('filament.*', 'livewire.*') || $request->is('livewire*', 'filament*')) {
            return $next($request);
        }

        return redirect()->away(rtrim(config('app.url'), '/').$request->getRequestUri(), 301);
    }
}
