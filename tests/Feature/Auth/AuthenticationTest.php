<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\UserPrivilege;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $username, string $password = 'password')
    {
        return $this->post('/login', compact('username', 'password'));
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertInertia(fn ($page) => $page->component('Auth/Login'));
    }

    public function test_a_dms_user_signs_in_with_tdh_credentials(): void
    {
        $user = User::factory()->doctor()->create(['username' => 'jdoe', 'remember_token' => 'owned-by-hris']);

        $this->login('jdoe')->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'user_id' => $user->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'remember_token' => 'owned-by-hris'], 'user');
    }

    public function test_signing_in_never_rewrites_the_shared_password_hash(): void
    {
        $hash = password_hash('password', PASSWORD_BCRYPT, ['cost' => 5]); // differs from this app's cost
        $user = User::factory()->doctor()->create(['username' => 'jdoe', 'password' => $hash]);

        $this->login('jdoe');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'password' => $hash], 'user');
        $this->assertFalse(config('hashing.rehash_on_login'));
    }

    public function test_a_hospital_user_without_a_dms_role_is_refused(): void
    {
        $user = User::factory()->create(['username' => 'nurse']);
        UserPrivilege::create(['user_id' => $user->id, 'syscode' => 'paperless', 'level' => 'doctor']);

        $this->login('nurse')->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login_refused', 'user_id' => $user->id]);
    }

    public function test_an_unknown_role_is_refused(): void
    {
        $user = User::factory()->create(['username' => 'odd']);
        UserPrivilege::create(['user_id' => $user->id, 'syscode' => 'dms', 'level' => 'superuser']);

        $this->login('odd')->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_wrong_password_and_inactive_accounts_are_refused(): void
    {
        User::factory()->doctor()->create(['username' => 'jdoe']);
        User::factory()->doctor()->inactive()->create(['username' => 'retired']);

        $this->login('jdoe', 'wrong')->assertSessionHasErrors('username');
        $this->login('retired')->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        User::factory()->doctor()->create(['username' => 'jdoe']);

        for ($i = 0; $i < 5; $i++) {
            $this->login('jdoe', 'wrong');
        }

        $this->login('JDOE')->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_a_session_ends_when_the_role_or_account_is_removed(): void
    {
        $user = User::factory()->doctor()->create();
        $this->actingAs($user)->get('/')->assertOk();

        UserPrivilege::where('user_id', $user->id)->delete();

        $this->actingAs(User::find($user->id))->get('/')->assertRedirect('/login');
        $this->assertGuest();

        $this->actingAs(User::factory()->doctor()->inactive()->create())->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_the_page_never_receives_credentials(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertInertia(fn ($page) => $page
            ->where('auth.user.role', 'admin')
            ->missing('auth.user.password')
            ->missing('auth.user.username'));
    }

    public function test_tdh_user_is_read_only_outside_tests(): void
    {
        $user = User::factory()->doctor()->create();
        $this->app['env'] = 'production';

        $this->expectException(LogicException::class);
        $user->forceFill(['status' => '0'])->save();
    }
}
