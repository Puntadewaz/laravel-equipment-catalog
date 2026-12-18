<?php

namespace Database\Seeders;

use App\Enums\Ability;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Syncs the code-defined permissions and the two system roles. Idempotent: safe to run repeatedly.
 *
 * Re-runs never revoke what an admin changed. A system role gets its default permissions only when it
 * is first created. The `admin` role always gets the admin core permissions, so the admin area
 * cannot be locked out by a re-seed.
 */
class RoleSeeder extends Seeder
{
    use WithoutModelEvents;

    /** @var list<Ability> */
    private const VIEWER_DEFAULTS = [
        Ability::ViewEquipment,
        Ability::ViewCategories,
    ];

    public function run(): void
    {
        $permissionIds = collect(Ability::cases())
            ->map(fn (Ability $ability) => Permission::query()->firstOrCreate(['name' => $ability->value])->id);

        $admin = Role::query()->firstOrCreate(
            ['slug' => Role::ADMIN],
            ['name' => 'Admin', 'is_system' => true],
        );

        if ($admin->wasRecentlyCreated) {
            $admin->permissions()->sync($permissionIds);
        }

        $adminCoreIds = Permission::query()
            ->whereIn('name', array_map(fn (Ability $ability) => $ability->value, Ability::adminCore()))
            ->pluck('id');
        $admin->permissions()->syncWithoutDetaching($adminCoreIds);

        $viewer = Role::query()->firstOrCreate(
            ['slug' => Role::VIEWER],
            ['name' => 'Viewer', 'is_system' => true],
        );

        if ($viewer->wasRecentlyCreated) {
            $viewer->permissions()->sync(
                Permission::query()
                    ->whereIn('name', array_map(fn (Ability $ability) => $ability->value, self::VIEWER_DEFAULTS))
                    ->pluck('id'),
            );
        }
    }
}
