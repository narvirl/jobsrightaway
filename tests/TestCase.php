<?php

namespace Tests;

use App\Http\Middleware\RequireAdminSignIn;
use App\Models\User;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Request;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Kept in a static property, so a test that runs as production would pass its hosts on to the next one.
        Request::setTrustedHosts([]);

        // The real check asks a website; tests treat only "password" as leaked.
        $this->app->instance(UncompromisedVerifier::class, new class implements UncompromisedVerifier
        {
            public function verify($data): bool
            {
                return $data['value'] !== 'password';
            }
        });
    }

    /**
     * Sign in the way an admin does: on the admin page, with an authenticator app set up.
     */
    protected function signInToAdmin(User $admin): void
    {
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($admin)->withSession([RequireAdminSignIn::SESSION_KEY => $admin->id]);
    }
}
