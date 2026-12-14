<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\GoogleAnalytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View
    {
        $this->rememberReturnUrl($request);

        return view('auth.login');
    }

    public function login(Request $request, GoogleAnalytics $analytics): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if ($request->user()->isDisabled()) {
            Auth::logout();

            throw ValidationException::withMessages(['email' => User::DISABLED_MESSAGE]);
        }

        $request->session()->regenerate();
        $analytics->queueEvent('login', ['method' => 'email']);

        return redirect()->intended(route('account.dashboard'));
    }

    public function showRegister(Request $request): View
    {
        $this->rememberReturnUrl($request);

        return view('auth.register');
    }

    /**
     * "Sign in to save" and "post a job" links pass the page to come back to; only same-site URLs are kept.
     */
    private function rememberReturnUrl(Request $request): void
    {
        $return = (string) $request->query('return');

        if ($return !== '' && str_starts_with($return, rtrim(url('/'), '/').'/')) {
            $request->session()->put('url.intended', $return);
        }
    }

    public function register(Request $request, GoogleAnalytics $analytics): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // Guest profiles with this email are deliberately not attached: the address isn't verified,
        // so attaching them would expose someone else's details to whoever registers first.
        $user = User::create($data);

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $analytics->queueEvent('sign_up', ['method' => 'email']);

        return redirect()->intended(route('account.profile'))->with('status', 'Welcome! Complete your profile so you can apply in one click.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
