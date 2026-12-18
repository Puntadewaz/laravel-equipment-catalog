<?php

namespace Tests\Feature\Roles;

use App\Enums\Ability;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_every_role_page(): void
    {
        $admin = $this->admin();
        $adminRole = $this->systemRole(Role::ADMIN);

        $this->actingAs($admin)->get('/roles')->assertOk()->assertSee('Tambah role');
        $this->actingAs($admin)->get('/roles/create')->assertOk();
        $this->actingAs($admin)->get("/roles/{$adminRole->id}/edit")->assertOk();
    }

    public function test_viewer_gets_403_on_every_role_action(): void
    {
        $viewer = $this->viewer();
        $role = $this->customRole('Operator', [Ability::ViewEquipment]);

        $this->actingAs($viewer)->get('/roles')->assertForbidden();
        $this->actingAs($viewer)->get('/roles/create')->assertForbidden();
        $this->actingAs($viewer)->get("/roles/{$role->id}/edit")->assertForbidden();
        $this->actingAs($viewer)->post('/roles', ['name' => 'Baru', 'permissions' => []])->assertForbidden();
        $this->actingAs($viewer)->put("/roles/{$role->id}", ['name' => 'Diubah', 'permissions' => []])->assertForbidden();
        $this->actingAs($viewer)->delete("/roles/{$role->id}")->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'Operator']);
        $this->assertDatabaseMissing('roles', ['name' => 'Baru']);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/roles')->assertRedirect('/login');
    }

    public function test_admin_creates_role_with_chosen_permissions(): void
    {
        $this->actingAs($this->admin())
            ->post('/roles', [
                'name' => 'Operator Gudang',
                'permissions' => ['equipment.view', 'equipment.create', 'category.view'],
            ])
            ->assertRedirect('/roles')
            ->assertSessionHas('status', 'Role berhasil ditambahkan.');

        $role = Role::query()->where('slug', 'operator-gudang')->firstOrFail();

        $this->assertSame('Operator Gudang', $role->name);
        $this->assertFalse($role->is_system);
        $this->assertSame(
            ['category.view', 'equipment.create', 'equipment.view'],
            $role->permissions()->pluck('name')->sort()->values()->all(),
        );
    }

    public function test_role_name_must_be_unique(): void
    {
        $this->actingAs($this->admin())
            ->post('/roles', ['name' => 'Admin', 'permissions' => []])
            ->assertSessionHasErrors(['name' => 'Nama role sudah dipakai.']);
    }

    public function test_name_that_maps_to_an_existing_slug_is_rejected(): void
    {
        // Different case, so the unique name check passes, but the slug "admin" is taken.
        $this->actingAs($this->admin())
            ->post('/roles', ['name' => 'ADMIN', 'permissions' => []])
            ->assertSessionHasErrors('name');

        // Count instead of a name lookup: MySQL collations compare names case-insensitively.
        $this->assertSame(2, Role::query()->count(), 'Role baru tidak boleh tersimpan.');
    }

    public function test_unknown_permission_name_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post('/roles', ['name' => 'Tamu', 'permissions' => ['equipment.nuke']])
            ->assertSessionHasErrors('permissions.0');

        $this->assertDatabaseMissing('roles', ['name' => 'Tamu']);
    }

    public function test_admin_can_rename_a_role_and_change_its_permissions(): void
    {
        $role = $this->customRole('Gudang', [Ability::ViewEquipment]);

        $this->actingAs($this->admin())
            ->put("/roles/{$role->id}", ['name' => 'Gudang Utama', 'permissions' => ['category.view']])
            ->assertRedirect('/roles');

        $role->refresh();
        $this->assertSame('Gudang Utama', $role->name);
        $this->assertSame('gudang', $role->slug, 'Kode role tidak boleh berubah.');
        $this->assertSame(['category.view'], $role->permissions()->pluck('name')->all());
    }

    public function test_admin_role_cannot_lose_its_admin_core_permissions(): void
    {
        $adminRole = $this->systemRole(Role::ADMIN);

        $this->actingAs($this->admin())
            ->put("/roles/{$adminRole->id}", ['name' => 'Admin', 'permissions' => ['equipment.view']])
            ->assertSessionHasErrors('permissions');

        $this->assertEqualsCanonicalizing(
            collect(Ability::cases())->map->value->all(),
            $adminRole->permissions()->pluck('name')->all(),
            'Kegagalan validasi tidak boleh mengubah hak role Admin.',
        );
    }

    public function test_system_role_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $adminRole = $this->systemRole(Role::ADMIN);
        $viewerRole = $this->systemRole(Role::VIEWER);

        $this->actingAs($admin)
            ->delete("/roles/{$adminRole->id}")
            ->assertRedirect('/roles')
            ->assertSessionHas('error', 'Role sistem tidak bisa dihapus.');

        $this->actingAs($admin)
            ->delete("/roles/{$viewerRole->id}")
            ->assertSessionHas('error', 'Role sistem tidak bisa dihapus.');

        $this->assertDatabaseHas('roles', ['slug' => Role::ADMIN]);
        $this->assertDatabaseHas('roles', ['slug' => Role::VIEWER]);
    }

    public function test_role_in_use_cannot_be_deleted(): void
    {
        $role = $this->customRole('Operator', [Ability::ViewEquipment]);
        $this->userIn($role);

        $this->actingAs($this->admin())
            ->delete("/roles/{$role->id}")
            ->assertRedirect('/roles')
            ->assertSessionHas('error', 'Role tidak bisa dihapus karena masih dipakai 1 pengguna. Pindahkan pengguna tersebut ke role lain terlebih dahulu.');

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_unused_custom_role_can_be_deleted_and_its_grants_go_with_it(): void
    {
        $role = $this->customRole('Sementara', [Ability::ViewEquipment, Ability::ViewCategories]);

        $this->actingAs($this->admin())
            ->delete("/roles/{$role->id}")
            ->assertRedirect('/roles')
            ->assertSessionHas('status', 'Role berhasil dihapus.');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertDatabaseMissing('permission_role', ['role_id' => $role->id]);
        $this->assertDatabaseCount('permissions', 9);
    }

    public function test_role_edit_that_removes_the_only_remaining_manager_is_refused(): void
    {
        // The only active user with user.manage and role.manage holds this custom role and tries to drop both.
        $role = $this->customRole('Pengelola', [Ability::ManageUsers, Ability::ManageRoles]);
        $manager = $this->userIn($role);

        $this->actingAs($manager)
            ->put("/roles/{$role->id}", ['name' => 'Pengelola', 'permissions' => ['equipment.view']])
            ->assertSessionHasErrors('permissions');

        $this->assertEqualsCanonicalizing(
            ['role.manage', 'user.manage'],
            $role->fresh()->permissions()->pluck('name')->all(),
        );
    }

    public function test_role_edit_is_allowed_when_another_active_manager_remains(): void
    {
        $role = $this->customRole('Pengelola', [Ability::ManageUsers, Ability::ManageRoles]);
        $this->userIn($role, 'pengelola-a@example.test');
        $this->admin();

        $this->actingAs($this->admin())
            ->put("/roles/{$role->id}", ['name' => 'Pengelola', 'permissions' => ['equipment.view']])
            ->assertRedirect('/roles');

        $this->assertSame(['equipment.view'], $role->fresh()->permissions()->pluck('name')->all());
    }

    public function test_user_form_lists_roles_from_the_database(): void
    {
        $this->customRole('Operator Gudang', [Ability::ViewEquipment]);

        $this->actingAs($this->admin())
            ->get('/users/create')
            ->assertOk()
            ->assertSee('value="operator-gudang"', false)
            ->assertSee('Operator Gudang');
    }

    public function test_user_can_be_assigned_a_custom_role(): void
    {
        $role = $this->customRole('Operator Gudang', [Ability::ViewEquipment]);

        $this->actingAs($this->admin())
            ->post('/users', [
                'name' => 'Budi',
                'email' => 'budi@example.test',
                'role' => $role->slug,
                'is_active' => '1',
                'password' => 'rahasia-panjang',
                'password_confirmation' => 'rahasia-panjang',
            ])
            ->assertRedirect('/users');

        $this->assertDatabaseHas('users', ['email' => 'budi@example.test', 'role' => 'operator-gudang']);
    }

    public function test_user_cannot_be_assigned_a_role_that_does_not_exist(): void
    {
        $this->actingAs($this->admin())
            ->post('/users', [
                'name' => 'Budi',
                'email' => 'budi@example.test',
                'role' => 'hantu',
                'is_active' => '1',
                'password' => 'rahasia-panjang',
                'password_confirmation' => 'rahasia-panjang',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'budi@example.test']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => Role::ADMIN]);
    }

    private function viewer(): User
    {
        return User::factory()->create(['role' => Role::VIEWER]);
    }

    private function systemRole(string $slug): Role
    {
        return Role::query()->where('slug', $slug)->firstOrFail();
    }

    /**
     * @param  list<Ability>  $abilities
     */
    private function customRole(string $name, array $abilities): Role
    {
        $role = Role::query()->create([
            'slug' => Str::slug($name),
            'name' => $name,
            'is_system' => false,
        ]);

        $role->permissions()->sync(
            Permission::query()->whereIn('name', array_map(fn (Ability $a) => $a->value, $abilities))->pluck('id'),
        );

        return $role;
    }

    private function userIn(Role $role, string $email = 'pengguna@example.test', bool $active = true): User
    {
        return User::factory()->create([
            'email' => $email,
            'role' => $role->slug,
            'is_active' => $active,
        ]);
    }
}
