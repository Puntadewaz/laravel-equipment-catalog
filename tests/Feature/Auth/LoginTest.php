<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_see_login_form(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Login');
    }

    public function test_user_logs_in_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'secret-password',
            'role' => UserRole::Admin,
        ]);

        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'secret-password'])
            ->assertRedirect('/equipment');

        $this->assertAuthenticatedAs($user);
    }

    public function test_root_redirects_guest_to_login_via_equipment(): void
    {
        $this->get('/')
            ->assertRedirect('/equipment');

        $this->get('/equipment')
            ->assertRedirect('/login');
    }

    public function test_root_redirects_authenticated_user_to_equipment(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect('/equipment');
    }

    public function test_wrong_password_is_rejected_with_generic_message(): void
    {
        User::factory()->create(['email' => 'admin@example.test', 'password' => 'secret-password']);

        $this->from('/login')
            ->post('/login', ['email' => 'admin@example.test', 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        $this->assertGuest();
    }

    public function test_unknown_email_gets_the_same_message_as_wrong_password(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'tidak-ada@example.test', 'password' => 'apa-saja'])
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        $this->assertGuest();
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->from('/login')
            ->post('/login', [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_logout_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_registration_and_password_reset_are_not_available(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
        $this->post('/forgot-password', [])->assertNotFound();
    }
}
