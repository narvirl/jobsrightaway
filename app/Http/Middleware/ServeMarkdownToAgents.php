<?php

namespace App\Http\Middleware;

use App\Services\MarkdownPage;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets AI agents read any public page as Markdown by sending Accept: text/markdown, and tells
 * them so: every HTML page carries a Link header to its Markdown version and to /llms.txt.
 */
class ServeMarkdownToAgents
{
    public function __construct(private MarkdownPage $markdown) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodCacheable()
            || $request->routeIs('filament.*')
            || ! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            || $response->getContent() === false) {
            return $response;
        }

        $response->setVary('Accept', false);

        if ($request->prefers(['text/html', 'text/markdown']) === 'text/markdown' && ! $response->isRedirection()) {
            $response->setContent($this->markdown->fromHtml((string) $response->getContent(), $request->fullUrl()));
            $response->headers->set('Content-Type', 'text/markdown; charset=UTF-8');

            return $response;
        }

        $response->headers->set('Link', implode(', ', [
            '<'.$request->fullUrl().'>; rel="alternate"; type="text/markdown"',
            '<'.route('llms').'>; rel="describedby"; type="text/plain"; title="llms.txt"',
            '<'.route('sitemap').'>; rel="sitemap"; type="application/xml"',
        ]), false);

        return $response;
    }
}
