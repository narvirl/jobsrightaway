<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drops lists sent where the site expects a single value ("?q[]=x"), which only bots and broken links do.
 */
class IgnoreMalformedQuery
{
    private const SINGLE_VALUES = ['q', 'location', 'company', 'page', 'sort', 'posted', 'india', 'category', 'job', 'return', 'email'];

    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::SINGLE_VALUES as $name) {
            if (is_array($request->query->all()[$name] ?? null)) {
                $request->query->remove($name);
            }
        }

        return $next($request);
    }
}
