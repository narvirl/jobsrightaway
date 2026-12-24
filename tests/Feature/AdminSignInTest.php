<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSignInTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate(User::ADMIN_ROLE));
    }

    public function test_an_admin_without_an_authenticator_app_must_set_one_up_first(): void
    {
        $this->signIn();

        $this->get('/admin')->assertRedirect(Filament::getPanel('admin')->getSetUpRequiredMultiFactorAuthenticationUrl());
    }

    public function test_the_password_alone_does_not_open_the_panel(): void
    {
        $this->admin->saveAppAuthenticationSecret(self::SECRET);

        $this->signIn();

        $this->assertGuest();
    }

    public function test_the_authenticator_code_opens_the_panel(): void
    {
        $this->admin->saveAppAuthenticationSecret(self::SECRET);

        $this->signIn()
            ->fillForm(['app' => ['code' => app(Google2FA::class)->getCurrentOtp(self::SECRET)]], 'multiFactorChallengeForm')
            ->call('authenticate');

        $this->assertAuthenticatedAs($this->admin);
        $this->get('/admin')->assertOk();
    }

    public function test_signing_in_on_the_website_does_not_open_the_panel(): void
    {
        $this->admin->saveAppAuthenticationSecret(self::SECRET);

        $this->post('/login', ['email' => $this->admin->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($this->admin);

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_a_lost_authenticator_app_can_be_reset(): void
    {
        $this->admin->saveAppAuthenticationSecret(self::SECRET);

        $this->artisan('users:reset-two-factor', ['email' => $this->admin->email])->assertSuccessful();

        $this->assertNull($this->admin->fresh()->app_authentication_secret);
    }

    private function signIn(): Testable
    {
        return Livewire::test(Login::class)
            ->fillForm(['email' => $this->admin->email, 'password' => 'password'])
            ->call('authenticate');
    }
}
