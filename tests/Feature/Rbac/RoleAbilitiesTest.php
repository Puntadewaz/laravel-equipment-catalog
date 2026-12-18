<?php

namespace Tests\Feature\Rbac;

use App\Enums\Ability;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RoleAbilitiesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_ability_is_registered_as_a_gate(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);

        foreach (Ability::cases() as $ability) {
            $this->assertTrue(Gate::forUser($admin)->has($ability->value), "Gate {$ability->value} belum terdaftar.");
        }
    }

    public function test_admin_holds_every_management_ability(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);

        foreach (Ability::cases() as $ability) {
            $this->assertTrue(Gate::forUser($admin)->allows($ability->value), "Admin seharusnya memiliki {$ability->value}.");
        }
    }

    public function test_viewer_holds_no_management_ability(): void
    {
        $viewer = User::factory()->create(['role' => Role::VIEWER]);

        $this->assertTrue(Gate::forUser($viewer)->allows(Ability::ViewEquipment->value));
        $this->assertTrue(Gate::forUser($viewer)->allows(Ability::ViewCategories->value));

        $management = array_filter(
            Ability::cases(),
            fn (Ability $ability) => ! in_array($ability, [Ability::ViewEquipment, Ability::ViewCategories], true),
        );

        foreach ($management as $ability) {
            $this->assertTrue(Gate::forUser($viewer)->denies($ability->value), "Viewer tidak boleh memiliki {$ability->value}.");
        }
    }

    public function test_reseeding_keeps_admin_changes_but_restores_admin_core(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = Role::query()->where('slug', Role::ADMIN)->firstOrFail();
        $admin->permissions()->detach(Permission::query()->where('name', Ability::DeleteEquipment->value)->value('id'));
        $admin->permissions()->detach(Permission::query()->where('name', Ability::ManageRoles->value)->value('id'));

        $this->seed(RoleSeeder::class);

        $granted = $admin->fresh()->permissions()->pluck('name')->all();
        $this->assertNotContains(Ability::DeleteEquipment->value, $granted, 'Re-seed tidak boleh mencabut perubahan admin.');
        $this->assertContains(Ability::ManageRoles->value, $granted, 'Hak inti admin harus dipulihkan.');
    }

    public function test_seeded_permissions_match_the_ability_enum(): void
    {
        $this->seed(RoleSeeder::class);

        $stored = Permission::query()->pluck('name')->sort()->values()->all();
        $expected = collect(Ability::cases())->map->value->sort()->values()->all();

        $this->assertSame($expected, $stored);
    }
}
