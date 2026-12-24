<?php

namespace App\Filament\Auth;

use App\Http\Middleware\RequireAdminSignIn;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Facades\Filament;

/**
 * Marks the session as signed in here, with the authenticator code (see RequireAdminSignIn).
 */
class Login extends FilamentLogin
{
    public function authenticate(): ?LoginResponse
    {
        $response = parent::authenticate();

        if ($response !== null && Filament::auth()->check()) {
            session()->put(RequireAdminSignIn::SESSION_KEY, Filament::auth()->id());
        }

        return $response;
    }
}
