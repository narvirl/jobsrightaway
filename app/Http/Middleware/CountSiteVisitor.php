<?php

namespace App\Http\Middleware;

use App\Services\VisitorCounter;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Counts each browser once (a year-long cookie marks it) on its first successful page; bots are skipped.
 */
class CountSiteVisitor
{
    public function __construct(private VisitorCounter $counter) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET')
            && ! $request->ajax()
            && ! $request->cookies->has(VisitorCounter::VISITOR_COOKIE)
            && $response->getStatusCode() < 400
            && ! $this->counter->isBot($request)) {
            $this->counter->countSiteVisitor();
            $response->headers->setCookie(Cookie::create(VisitorCounter::VISITOR_COOKIE, '1', now()->addYear(), sameSite: 'lax'));
        }

        return $response;
    }
}
