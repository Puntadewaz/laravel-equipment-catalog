<?php

namespace Tests\Feature\Profile;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_every_role_can_open_their_profile(): void
    {
        $this->actingAs($this->user(UserRole::Viewer))->get('/profile')->assertOk()->assertSee('Ganti password');
        $this->actingAs($this->user(UserRole::Admin))->get('/profile')->assertOk();
    }

    public function test_user_can_change_their_name_and_email(): void
    {
        $user = $this->user(UserRole::Viewer);

        $this->actingAs($user)
            ->put('/profile', ['name' => '  Nama Baru  ', 'email' => 'Baru@Example.test'])
            ->assertRedirect('/profile')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nama Baru', 'email' => 'baru@example.test']);
    }

    public function test_keeping_the_same_email_is_accepted(): void
    {
        $user = $this->user(UserRole::Viewer);

        $this->actingAs($user)
            ->put('/profile', ['name' => 'Lama', 'email' => $user->email])
            ->assertSessionHasNoErrors();
    }

    public function test_email_taken_by_another_account_is_rejected(): void
    {
        $other = $this->user(UserRole::Admin, 'other@example.test');
        $user = $this->user(UserRole::Viewer);

        $this->actingAs($user)
            ->put('/profile', ['name' => 'Nama', 'email' => $other->email])
            ->assertSessionHasErrors(['email' => 'Email sudah dipakai akun lain.']);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $user->email]);
    }

    public function test_name_and_email_are_required(): void
    {
        $this->actingAs($this->user(UserRole::Viewer))
            ->put('/profile', ['name' => '', 'email' => 'bukan-email'])
            ->assertSessionHasErrors(['name', 'email']);
    }

    public function test_password_change_requires_the_correct_current_password(): void
    {
        $user = $this->user(UserRole::Viewer);
        $hashBefore = $user->password;

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'salah-total',
                'password' => 'password-baru-1',
                'password_confirmation' => 'password-baru-1',
            ])
            ->assertSessionHasErrors(['current_password' => 'Password lama tidak sesuai.']);

        $this->assertSame($hashBefore, $user->fresh()->password);
    }

    public function test_password_confirmation_must_match(): void
    {
        $this->actingAs($this->user(UserRole::Viewer))
            ->put('/profile/password', [
                'current_password' => 'password',
                'password' => 'password-baru-1',
                'password_confirmation' => 'beda-sama-sekali',
            ])
            ->assertSessionHasErrors(['password' => 'Konfirmasi password tidak sama.']);
    }

    public function test_new_password_must_be_at_least_8_characters(): void
    {
        $this->actingAs($this->user(UserRole::Viewer))
            ->put('/profile/password', [
                'current_password' => 'password',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_new_password_must_differ_from_the_current_one(): void
    {
        $this->actingAs($this->user(UserRole::Viewer))
            ->put('/profile/password', [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_successful_password_change_stores_a_hash_and_keeps_the_session(): void
    {
        $user = $this->user(UserRole::Viewer);

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'password',
                'password' => 'password-baru-1',
                'password_confirmation' => 'password-baru-1',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('password-baru-1', $fresh->password));
        $this->assertFalse(Hash::check('password', $fresh->password));

        // The current session stays signed in after the change.
        $this->get('/profile')->assertOk();
    }

    private function user(UserRole $role, ?string $email = null): User
    {
        return User::factory()->create([
            'role' => $role,
            'email' => $email ?? fake()->unique()->safeEmail(),
        ]);
    }
}
