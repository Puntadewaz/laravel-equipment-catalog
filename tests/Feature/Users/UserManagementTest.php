<?php

namespace Tests\Feature\Users;

use App\Models\Role;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_viewer_gets_403_on_every_user_route_and_nothing_changes(): void
    {
        $viewer = $this->user(Role::VIEWER);
        $target = $this->user(Role::VIEWER, 'target@example.test');

        $this->actingAs($viewer)->get('/users')->assertForbidden();
        $this->actingAs($viewer)->get('/users/create')->assertForbidden();
        $this->actingAs($viewer)->get("/users/{$target->id}/edit")->assertForbidden();
        $this->actingAs($viewer)->post('/users', $this->createPayload('baru@example.test'))->assertForbidden();
        $this->actingAs($viewer)->put("/users/{$target->id}", $this->updatePayload($target, ['role' => 'admin']))->assertForbidden();
        $this->actingAs($viewer)->delete("/users/{$target->id}")->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'baru@example.test']);
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'viewer']);
        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }

    public function test_viewer_does_not_see_the_users_menu_but_admin_does(): void
    {
        $this->actingAs($this->user(Role::VIEWER))
            ->get('/equipment')
            ->assertOk()
            ->assertDontSee('href="'.url('/users').'"', false);

        $this->actingAs($this->user(Role::ADMIN))
            ->get('/equipment')
            ->assertOk()
            ->assertSee('href="'.url('/users').'"', false);
    }

    public function test_admin_sees_all_users_with_role_and_status(): void
    {
        $this->user(Role::VIEWER, 'nonaktif@example.test', false);

        $this->actingAs($this->user(Role::ADMIN))
            ->get('/users')
            ->assertOk()
            ->assertSee('nonaktif@example.test')
            ->assertSee('Nonaktif');
    }

    public function test_admin_can_create_a_user_with_a_hashed_password(): void
    {
        $this->actingAs($this->user(Role::ADMIN))
            ->post('/users', $this->createPayload('baru@example.test', 'viewer'))
            ->assertRedirect('/users')
            ->assertSessionHas('status');

        $created = User::query()->where('email', 'baru@example.test')->firstOrFail();
        $this->assertSame(Role::VIEWER, $created->role);
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('password-awal-1', $created->password));
    }

    public function test_create_rejects_duplicate_email_invalid_role_and_weak_password(): void
    {
        $this->user(Role::VIEWER, 'ada@example.test');
        $admin = $this->user(Role::ADMIN);

        $this->actingAs($admin)
            ->post('/users', $this->createPayload('ada@example.test'))
            ->assertSessionHasErrors(['email' => 'Email sudah dipakai akun lain.']);

        $this->actingAs($admin)
            ->post('/users', $this->createPayload('x@example.test', 'superuser'))
            ->assertSessionHasErrors('role');

        $this->actingAs($admin)
            ->post('/users', array_merge($this->createPayload('y@example.test'), ['password' => 'pendek', 'password_confirmation' => 'pendek']))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'x@example.test']);
        $this->assertDatabaseMissing('users', ['email' => 'y@example.test']);
    }

    public function test_admin_can_change_another_users_role_and_status(): void
    {
        $admin = $this->user(Role::ADMIN);
        $target = $this->user(Role::VIEWER, 'target@example.test');

        $this->actingAs($admin)
            ->put("/users/{$target->id}", $this->updatePayload($target, ['role' => 'admin', 'is_active' => '0']))
            ->assertRedirect('/users')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'admin', 'is_active' => false]);
    }

    public function test_admin_cannot_demote_their_own_account(): void
    {
        $admin = $this->user(Role::ADMIN);
        $this->user(Role::ADMIN, 'admin2@example.test');

        $this->actingAs($admin)
            ->put("/users/{$admin->id}", $this->updatePayload($admin, ['role' => 'viewer']))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->user(Role::ADMIN);
        $this->user(Role::ADMIN, 'admin2@example.test');

        $this->actingAs($admin)
            ->put("/users/{$admin->id}", $this->updatePayload($admin, ['is_active' => '0']))
            ->assertSessionHasErrors('is_active');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => true]);
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $admin = $this->user(Role::ADMIN);
        $this->user(Role::ADMIN, 'admin2@example.test');

        $this->actingAs($admin)
            ->delete("/users/{$admin->id}")
            ->assertSessionHasErrors(['user' => 'Anda tidak bisa menghapus akun sendiri.']);

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_delete_another_user(): void
    {
        $admin = $this->user(Role::ADMIN);
        $target = $this->user(Role::VIEWER, 'target@example.test');

        $this->actingAs($admin)->delete("/users/{$target->id}")->assertRedirect('/users');

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_the_last_active_admin_cannot_be_removed_by_another_actor(): void
    {
        $onlyAdmin = $this->user(Role::ADMIN, 'only@example.test');
        // Not an admin any more, so it cannot be the acting user in the UI. The service still
        // must refuse to leave the system without an active admin.
        $inactiveActor = $this->user(Role::VIEWER, 'actor@example.test', false);

        try {
            app(UserAccountService::class)->update($inactiveActor, $onlyAdmin, [
                'name' => $onlyAdmin->name,
                'email' => $onlyAdmin->email,
                'role' => Role::VIEWER,
                'is_active' => true,
            ]);
            $this->fail('Admin aktif terakhir seharusnya tidak bisa diturunkan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('role', $e->errors());
        }

        $this->assertDatabaseHas('users', ['id' => $onlyAdmin->id, 'role' => 'admin', 'is_active' => true]);
    }

    public function test_the_last_active_admin_cannot_be_deleted_by_another_actor(): void
    {
        $onlyAdmin = $this->user(Role::ADMIN, 'only@example.test');
        $inactiveActor = $this->user(Role::VIEWER, 'actor@example.test', false);

        $this->expectException(ValidationException::class);
        app(UserAccountService::class)->delete($inactiveActor, $onlyAdmin);
    }

    public function test_one_of_two_admins_can_be_deactivated(): void
    {
        $admin = $this->user(Role::ADMIN);
        $other = $this->user(Role::ADMIN, 'admin2@example.test');

        $this->actingAs($admin)
            ->put("/users/{$other->id}", $this->updatePayload($other, ['is_active' => '0']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $other->id, 'is_active' => false]);
    }

    public function test_deactivated_user_cannot_sign_in(): void
    {
        $this->user(Role::VIEWER, 'nonaktif@example.test', false);

        $this->post('/login', ['email' => 'nonaktif@example.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Email atau password salah.'])
            ->assertRedirect();

        $this->assertGuest();
    }

    public function test_deactivation_ends_an_open_session_on_the_next_request(): void
    {
        $user = $this->user(Role::VIEWER, 'aktif@example.test');
        $this->actingAs($user)->get('/equipment')->assertOk();

        $user->update(['is_active' => false]);

        $this->actingAs($user)->get('/equipment')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
    }

    public function test_deactivated_user_gets_401_on_the_api(): void
    {
        $user = $this->user(Role::ADMIN, 'nonaktif@example.test', false);

        $this->actingAs($user)
            ->getJson('/api/equipment')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_new_accounts_default_to_active(): void
    {
        $user = User::factory()->create(['role' => Role::VIEWER]);

        $this->assertTrue($user->fresh()->is_active);
    }

    private function user(string $role, ?string $email = null, bool $active = true): User
    {
        return User::factory()->create([
            'role' => $role,
            'email' => $email ?? fake()->unique()->safeEmail(),
            'is_active' => $active,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function createPayload(string $email, string $role = 'viewer'): array
    {
        return [
            'name' => 'Pengguna Baru',
            'email' => $email,
            'role' => $role,
            'is_active' => '1',
            'password' => 'password-awal-1',
            'password_confirmation' => 'password-awal-1',
        ];
    }

    /**
     * Full form payload for PUT. Overrides replace single fields.
     *
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function updatePayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->is_active ? '1' : '0',
        ], $overrides);
    }
}
