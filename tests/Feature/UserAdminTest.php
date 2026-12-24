<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate(User::ADMIN_ROLE));
        $this->signInToAdmin($this->admin);
    }

    public function test_admins_can_list_and_search_accounts(): void
    {
        $priya = User::factory()->create(['name' => 'Priya Sharma', 'email' => 'priya@example.com']);
        $arjun = User::factory()->create(['name' => 'Arjun Mehta']);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$priya, $arjun, $this->admin])
            ->searchTable('priya@')
            ->assertCanSeeTableRecords([$priya])
            ->assertCanNotSeeTableRecords([$arjun]);

        $this->get(ViewUser::getUrl(['record' => $priya]))->assertOk()->assertSee('priya@example.com');
    }

    public function test_the_signed_up_filter_shows_recent_accounts(): void
    {
        $recent = User::factory()->create();
        $old = User::factory()->create(['created_at' => now()->subDays(40)]);

        Livewire::test(ListUsers::class)
            ->filterTable('signed_up', '30')
            ->assertCanSeeTableRecords([$recent])
            ->assertCanNotSeeTableRecords([$old]);
    }

    public function test_visitors_without_the_admin_role_cannot_open_users(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(ListUsers::getUrl())
            ->assertForbidden();
    }

    public function test_a_disabled_account_cannot_sign_in_and_is_signed_out(): void
    {
        $user = User::factory()->create(['email' => 'priya@example.com']);

        Livewire::test(ListUsers::class)->callTableAction('disable', $user);

        $this->assertTrue($user->fresh()->isDisabled());

        $this->actingAs($user->fresh())
            ->get(route('account.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'priya@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => User::DISABLED_MESSAGE]);
        $this->assertGuest();

        $this->signInToAdmin($this->admin);
        Livewire::test(ListUsers::class)->callTableAction('enable', $user);

        $this->assertFalse($user->fresh()->isDisabled());
        auth()->logout();
        $this->post('/login', ['email' => 'priya@example.com', 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_disabled_admin_loses_the_panel(): void
    {
        $otherAdmin = User::factory()->create();
        $otherAdmin->assignRole(User::ADMIN_ROLE);
        $otherAdmin->disable();

        $this->actingAs($otherAdmin)->get(ListUsers::getUrl())->assertForbidden();
    }

    public function test_admins_can_grant_and_remove_the_admin_role(): void
    {
        $user = User::factory()->create();

        Livewire::test(ListUsers::class)->callTableAction('makeAdmin', $user);
        $this->assertTrue($user->fresh()->isAdmin());

        Livewire::test(ListUsers::class)->callTableAction('removeAdmin', $user);
        $this->assertFalse($user->fresh()->isAdmin());
    }

    public function test_admins_can_delete_an_account_but_not_their_own(): void
    {
        $user = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->assertTableActionHidden('delete', $this->admin)
            ->assertTableActionHidden('disable', $this->admin)
            ->assertTableActionHidden('removeAdmin', $this->admin)
            ->callTableAction('delete', $user);

        $this->assertModelMissing($user);
        $this->assertModelExists($this->admin);
    }

    public function test_bulk_disable_skips_your_own_account(): void
    {
        $users = User::factory()->count(2)->create();

        Livewire::test(ListUsers::class)->callTableBulkAction('disable', [...$users, $this->admin]);

        $this->assertSame(2, User::whereNotNull('disabled_at')->count());
        $this->assertFalse($this->admin->fresh()->isDisabled());
    }
}
