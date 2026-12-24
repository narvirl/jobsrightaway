<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens the admin panel only to sessions that signed in on the admin page.
 *
 * The website's own sign-in shares its sessions with the panel but asks for a password alone, so without
 * this check it would be a way around the authenticator code.
 */
class RequireAdminSignIn
{
    public const SESSION_KEY = 'admin_signed_in';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get(self::SESSION_KEY) === Filament::auth()->id()) {
            return $next($request);
        }

        Filament::auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->guest(Filament::getLoginUrl());
    }
}
