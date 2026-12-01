<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render_for_guests(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_first_user_is_admin_and_later_signups_are_pending_cashiers(): void
    {
        $payload = fn (string $email) => [
            'name' => 'Test User',
            'email' => $email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->post('/register', $payload('first@example.com'))->assertRedirect(route('login'));
        $first = User::where('email', 'first@example.com')->first();
        $this->assertSame('admin', $first->role);
        $this->assertTrue($first->is_approved);
        $this->assertGuest();

        $this->post('/register', $payload('second@example.com'))->assertRedirect(route('login'));
        $second = User::where('email', 'second@example.com')->first();
        $this->assertSame('cashier', $second->role);
        $this->assertFalse($second->is_approved);
        $this->assertGuest();
    }

    public function test_pending_cashier_cannot_log_in_until_approved_by_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $pending = User::factory()->pending()->create(['email' => 'new@example.com', 'password' => 'secret-pass-1']);

        $this->from('/login')
            ->post('/login', ['email' => 'new@example.com', 'password' => 'secret-pass-1'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)->post("/users/{$pending->id}/approve")->assertSessionHas('success');
        $this->assertTrue($pending->refresh()->is_approved);
        $this->post('/logout');

        $this->post('/login', ['email' => 'new@example.com', 'password' => 'secret-pass-1'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($pending);
    }

    public function test_cashier_cannot_approve_users(): void
    {
        $pending = User::factory()->pending()->create();

        $this->actingAs(User::factory()->cashier()->create())
            ->post("/users/{$pending->id}/approve")
            ->assertForbidden();
        $this->assertFalse($pending->refresh()->is_approved);
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['email' => 'cashier@example.com', 'password' => 'secret-pass-1']);

        $this->post('/login', ['email' => 'cashier@example.com', 'password' => 'secret-pass-1'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'cashier@example.com', 'password' => 'secret-pass-1']);

        $this->from('/login')
            ->post('/login', ['email' => 'cashier@example.com', 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logged_in_users_are_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect(route('dashboard'));
    }

    public function test_cashier_cannot_open_admin_pages_but_admin_can(): void
    {
        $adminOnly = ['/products', '/inventory', '/reports', '/users', '/settings', '/logs', '/transactions/export'];

        $this->actingAs(User::factory()->cashier()->create());
        foreach ($adminOnly as $url) {
            $this->get($url)->assertForbidden();
        }
        foreach (['/', '/sales', '/pos', '/transactions'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs(User::factory()->admin()->create());
        foreach ($adminOnly as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_admin_accounts_are_protected_and_staff_can_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $cashier = User::factory()->cashier()->create();

        // Admin accounts are hidden from the Users page, so they cannot be targeted by its actions.
        $this->actingAs($admin)->delete("/users/{$admin->id}")->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $this->put("/users/{$admin->id}", [
            'first_name' => 'A', 'last_name' => 'B', 'email' => $admin->email, 'role' => 'cashier',
        ])->assertNotFound();
        $this->assertSame('admin', $admin->refresh()->role);

        $this->delete("/users/{$cashier->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $cashier->id]);
    }

    public function test_app_starts_with_no_seeded_data(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('orders', 0);
    }
}
