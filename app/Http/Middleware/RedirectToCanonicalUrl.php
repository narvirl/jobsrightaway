<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every page one address: www goes to the main domain, a trailing slash is dropped, and the
 * folder the app is installed in (/release/public on the live server) never shows in a URL.
 */
class RedirectToCanonicalUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodCacheable()) {
            return $next($request);
        }

        $siteUrl = rtrim((string) config('app.url'), '/');
        $siteHost = parse_url($siteUrl, PHP_URL_HOST);
        $isWww = $request->getHost() === 'www.'.$siteHost;
        $origin = $isWww || $request->getHost() === $siteHost ? preg_replace('/^(https?:\/\/[^\/]+).*$/', '$1', $siteUrl) : $request->getSchemeAndHttpHost();

        $path = (string) strtok($request->getRequestUri(), '?');
        $folder = $request->getBaseUrl();
        $installedAt = rtrim((string) parse_url($siteUrl, PHP_URL_PATH), '/');

        if ($folder !== $installedAt && str_starts_with($path, $folder.'/')) {
            $path = $installedAt.substr($path, strlen($folder));
        }

        // One leading slash only: "//example.com" would send the visitor to another site.
        $path = '/'.trim($path, '/');

        if (! $isWww && $path === strtok($request->getRequestUri(), '?')) {
            return $next($request);
        }

        $query = (string) $request->server('QUERY_STRING');

        return redirect()->away($origin.($path === '/' ? '' : $path).($query === '' ? '' : '?'.$query), 301);
    }
}
