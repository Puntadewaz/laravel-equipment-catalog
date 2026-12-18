<?php

namespace Tests\Feature\Rbac;

use App\Enums\Ability;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RoleAbilitiesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_ability_is_registered_as_a_gate(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        foreach (Ability::cases() as $ability) {
            $this->assertTrue(Gate::forUser($admin)->has($ability->value), "Gate {$ability->value} belum terdaftar.");
        }
    }

    public function test_admin_holds_every_management_ability(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->assertTrue(Gate::forUser($admin)->allows(Ability::ManageEquipment->value));
        $this->assertTrue(Gate::forUser($admin)->allows(Ability::ManageCategories->value));
        $this->assertTrue(Gate::forUser($admin)->allows(Ability::ManageUsers->value));
    }

    public function test_viewer_holds_no_management_ability(): void
    {
        $viewer = User::factory()->create(['role' => UserRole::Viewer]);

        $this->assertSame([], UserRole::Viewer->abilities());
        $this->assertTrue(Gate::forUser($viewer)->denies(Ability::ManageEquipment->value));
        $this->assertTrue(Gate::forUser($viewer)->denies(Ability::ManageCategories->value));
        $this->assertTrue(Gate::forUser($viewer)->denies(Ability::ManageUsers->value));
    }
}
