<?php

namespace Tests\Feature\Roles;

use App\Enums\Ability;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * A custom role may hold only some permissions. Each route and API action must check the permission
 * it needs, and a change to the role must apply on the next request.
 */
class CustomRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private Equipment $item;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::query()->create(['name' => 'Elektronik']);

        $this->item = Equipment::query()->create([
            'code' => 'EQP-001',
            'name' => 'Proyektor',
            'category_id' => $category->id,
            'is_active' => true,
        ]);
    }

    public function test_read_only_custom_role_cannot_write_anywhere(): void
    {
        $user = $this->userWith([Ability::ViewEquipment]);

        $this->actingAs($user)->get('/equipment')->assertOk();
        $this->actingAs($user)->getJson('/api/equipment')->assertOk();

        $this->actingAs($user)->get('/equipment/create')->assertForbidden();
        $this->actingAs($user)->postJson('/api/equipment', $this->payload('EQP-NEW'))->assertForbidden();
        $this->actingAs($user)->putJson("/api/equipment/{$this->item->id}", $this->payload('EQP-001', 'Ubah'))->assertForbidden();
        $this->actingAs($user)->deleteJson("/api/equipment/{$this->item->id}")->assertForbidden();

        $this->assertDatabaseHas('equipment', ['id' => $this->item->id, 'name' => 'Proyektor']);
        $this->assertDatabaseMissing('equipment', ['code' => 'EQP-NEW']);
    }

    public function test_without_equipment_view_the_list_is_refused(): void
    {
        $user = $this->userWith([Ability::ViewCategories]);

        $this->actingAs($user)->get('/equipment')->assertForbidden();
        $this->actingAs($user)->getJson('/api/equipment')->assertForbidden();
        $this->actingAs($user)->get("/equipment/{$this->item->id}/edit")->assertForbidden();
    }

    public function test_without_category_view_the_category_list_is_refused(): void
    {
        $user = $this->userWith([Ability::ViewEquipment]);

        $this->actingAs($user)->get('/categories')->assertForbidden();
    }

    public function test_category_manage_allows_writes_without_equipment_access(): void
    {
        $user = $this->userWith([Ability::ViewCategories, Ability::ManageCategories]);

        $this->actingAs($user)->post('/categories', ['name' => 'Furnitur'])->assertRedirect('/categories');
        $this->assertDatabaseHas('categories', ['name' => 'Furnitur']);

        $this->actingAs($user)->get('/categories')->assertOk();
        $this->actingAs($user)->get('/equipment')->assertForbidden();
    }

    public function test_create_without_update_cannot_change_equipment(): void
    {
        $user = $this->userWith([Ability::ViewEquipment, Ability::CreateEquipment]);

        $this->actingAs($user)->postJson('/api/equipment', $this->payload('EQP-NEW'))->assertCreated();
        $this->actingAs($user)->putJson("/api/equipment/{$this->item->id}", $this->payload('EQP-001', 'Ubah'))->assertForbidden();
        $this->actingAs($user)->deleteJson("/api/equipment/{$this->item->id}")->assertForbidden();

        $this->assertDatabaseHas('equipment', ['id' => $this->item->id, 'name' => 'Proyektor']);
    }

    public function test_equipment_code_is_hidden_without_view_code(): void
    {
        $user = $this->userWith([Ability::ViewEquipment]);

        $item = $this->actingAs($user)->getJson('/api/equipment')->assertOk()->json('data.0');

        $this->assertArrayNotHasKey('code', $item);
        $this->actingAs($user)->get('/equipment')->assertOk()->assertDontSee('EQP-001');
    }

    public function test_equipment_code_is_shown_with_view_code(): void
    {
        $user = $this->userWith([Ability::ViewEquipment, Ability::ViewEquipmentCode]);

        $item = $this->actingAs($user)->getJson('/api/equipment')->assertOk()->json('data.0');

        $this->assertSame('EQP-001', $item['code']);
    }

    public function test_user_and_role_management_are_refused_without_their_permissions(): void
    {
        $user = $this->userWith([Ability::ViewEquipment, Ability::ViewCategories]);

        $this->actingAs($user)->get('/users')->assertForbidden();
        $this->actingAs($user)->get('/roles')->assertForbidden();
        $this->actingAs($user)->get('/profile')->assertOk();
    }

    public function test_permission_change_applies_on_the_next_request(): void
    {
        $role = $this->roleWith([Ability::ViewEquipment]);
        $user = $this->userIn($role);

        $this->actingAs($user->fresh())->get('/equipment')->assertOk();

        $role->permissions()->detach();

        $this->actingAs($user->fresh())->get('/equipment')->assertForbidden();
    }

    /**
     * @param  list<Ability>  $abilities
     */
    private function userWith(array $abilities): User
    {
        return $this->userIn($this->roleWith($abilities));
    }

    /**
     * @param  list<Ability>  $abilities
     */
    private function roleWith(array $abilities): Role
    {
        $role = Role::query()->create([
            'slug' => Str::slug('Role '.Str::random(6)),
            'name' => 'Role '.Str::random(6),
            'is_system' => false,
        ]);

        $role->permissions()->sync(
            Permission::query()->whereIn('name', array_map(fn (Ability $a) => $a->value, $abilities))->pluck('id'),
        );

        return $role;
    }

    private function userIn(Role $role): User
    {
        return User::factory()->create(['role' => $role->slug]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $code, string $name = 'Nama Uji'): array
    {
        return [
            'code' => $code,
            'name' => $name,
            'category_id' => Category::query()->value('id'),
            'is_active' => true,
        ];
    }
}
