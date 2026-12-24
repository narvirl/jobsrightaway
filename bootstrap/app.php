<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\CountSiteVisitor;
use App\Http\Middleware\IgnoreMalformedQuery;
use App\Http\Middleware\RedirectAdminHost;
use App\Http\Middleware\RedirectToCanonicalUrl;
use App\Http\Middleware\ServeMarkdownToAgents;
use App\Http\Middleware\SignOutDisabledUsers;
use App\Http\Middleware\TrackEngagement;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Mail providers POST here for one-click unsubscribe; the URL signature protects it.
        $middleware->preventRequestForgery(except: ['alerts/unsubscribe/*']);

        // Before anything else, so every page has exactly one address and the redirects need no database.
        $middleware->prepend(RedirectToCanonicalUrl::class);
        $middleware->append(AddSecurityHeaders::class);

        // Links in emails (such as password resets) are built from the address of the request, so accept only our own.
        $middleware->trustHosts();

        // Changing a password signs out every other device.
        $middleware->authenticateSessions();

        $middleware->redirectUsersTo(fn () => route('account.dashboard'));

        $middleware->web(append: [
            IgnoreMalformedQuery::class,
            RedirectAdminHost::class,
            SignOutDisabledUsers::class,
            TrackEngagement::class,
            CountSiteVisitor::class,
            ServeMarkdownToAgents::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
