<?php

namespace Tests\Feature\Equipment;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentAccessTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::query()->create(['name' => 'Elektronik']);
    }

    public function test_guest_gets_401_on_list(): void
    {
        $this->getJson('/api/equipment')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_guest_gets_401_on_write(): void
    {
        $item = $this->createEquipment();

        $this->postJson('/api/equipment', $this->payload('EQP-NEW'))
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
        $this->putJson("/api/equipment/{$item->id}", $this->payload('EQP-X'))->assertUnauthorized();
        $this->deleteJson("/api/equipment/{$item->id}")->assertUnauthorized();

        $this->assertDatabaseHas('equipment', ['id' => $item->id, 'code' => $item->code]);
    }

    public function test_viewer_can_read_the_list(): void
    {
        $this->createEquipment('EQP-001');

        $this->actingAs($this->viewer())
            ->getJson('/api/equipment')
            ->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonMissingPath('data.0.code')
            ->assertJsonPath('data.0.name', 'Nama EQP-001')
            ->assertJsonPath('data.0.category.name', 'Elektronik')
            ->assertJsonStructure(['success', 'message', 'data', 'meta' => ['current_page', 'last_page', 'per_page', 'total']]);
    }

    public function test_viewer_cannot_create_equipment(): void
    {
        $this->actingAs($this->viewer())
            ->postJson('/api/equipment', $this->payload('EQP-NEW'))
            ->assertForbidden()
            ->assertJson(['success' => false, 'code' => 'FORBIDDEN']);

        $this->assertDatabaseMissing('equipment', ['code' => 'EQP-NEW']);
    }

    public function test_viewer_cannot_update_equipment(): void
    {
        $item = $this->createEquipment('EQP-001');

        $this->actingAs($this->viewer())
            ->putJson("/api/equipment/{$item->id}", $this->payload('EQP-001', 'Diubah'))
            ->assertForbidden()
            ->assertJson(['code' => 'FORBIDDEN']);

        $this->assertDatabaseHas('equipment', ['id' => $item->id, 'name' => 'Nama EQP-001']);
    }

    public function test_viewer_cannot_delete_equipment(): void
    {
        $item = $this->createEquipment('EQP-001');

        $this->actingAs($this->viewer())
            ->deleteJson("/api/equipment/{$item->id}")
            ->assertForbidden()
            ->assertJson(['code' => 'FORBIDDEN']);

        $this->assertDatabaseHas('equipment', ['id' => $item->id]);
    }

    public function test_admin_can_create_equipment(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/api/equipment', $this->payload('EQP-NEW'))
            ->assertCreated()
            ->assertJsonPath('data.code', 'EQP-NEW');

        $this->assertDatabaseHas('equipment', ['code' => 'EQP-NEW']);
    }

    public function test_admin_can_update_equipment(): void
    {
        $item = $this->createEquipment('EQP-001');

        $this->actingAs($this->admin())
            ->putJson("/api/equipment/{$item->id}", $this->payload('EQP-001', 'Nama Baru'))
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru');

        $this->assertDatabaseHas('equipment', ['id' => $item->id, 'name' => 'Nama Baru']);
    }

    public function test_admin_can_delete_equipment(): void
    {
        $item = $this->createEquipment('EQP-001');

        $this->actingAs($this->admin())
            ->deleteJson("/api/equipment/{$item->id}")
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('equipment', ['id' => $item->id]);
    }

    public function test_duplicate_code_is_rejected_on_create(): void
    {
        $this->createEquipment('EQP-001');

        $this->actingAs($this->admin())
            ->postJson('/api/equipment', $this->payload('EQP-001'))
            ->assertUnprocessable()
            ->assertJson(['success' => false, 'code' => 'VALIDATION_FAILED'])
            ->assertJsonValidationErrors(['code'])
            ->assertJsonPath('errors.code.0', 'Kode peralatan sudah dipakai.');
    }

    public function test_update_keeping_the_same_code_succeeds(): void
    {
        $item = $this->createEquipment('EQP-001');

        $this->actingAs($this->admin())
            ->putJson("/api/equipment/{$item->id}", $this->payload('EQP-001', 'Nama Lain'))
            ->assertOk();
    }

    public function test_update_to_another_items_code_is_rejected(): void
    {
        $this->createEquipment('EQP-001');
        $second = $this->createEquipment('EQP-002');

        $this->actingAs($this->admin())
            ->putJson("/api/equipment/{$second->id}", $this->payload('EQP-001'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    /**
     * The code is read-only after creation: any different code on update is rejected,
     * even when it is not taken by another item.
     */
    public function test_admin_cannot_change_the_code_on_update(): void
    {
        $item = $this->createEquipment('EQP-001');

        $this->actingAs($this->admin())
            ->putJson("/api/equipment/{$item->id}", $this->payload('EQP-999', 'Nama Baru'))
            ->assertUnprocessable()
            ->assertJson(['success' => false, 'code' => 'VALIDATION_FAILED'])
            ->assertJsonValidationErrors(['code'])
            ->assertJsonPath('errors.code.0', 'Kode peralatan tidak dapat diubah.');

        $this->assertDatabaseHas('equipment', ['id' => $item->id, 'code' => 'EQP-001', 'name' => 'Nama EQP-001']);
        $this->assertDatabaseMissing('equipment', ['code' => 'EQP-999']);
    }

    public function test_admin_list_includes_the_code(): void
    {
        $this->createEquipment('EQP-001');

        $this->actingAs($this->admin())
            ->getJson('/api/equipment')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'EQP-001');
    }

    public function test_viewer_response_never_contains_the_code(): void
    {
        $this->createEquipment('EQP-001');

        // The fixture name contains the code text, so check the JSON key itself.
        $this->actingAs($this->viewer())
            ->getJson('/api/equipment')
            ->assertOk()
            ->assertJsonMissingPath('data.0.code')
            ->assertDontSee('"code"', false);
    }

    public function test_viewer_edit_page_does_not_render_the_code(): void
    {
        $item = $this->createEquipment('EQP-001');

        $this->actingAs($this->viewer())
            ->get("/equipment/{$item->id}/edit")
            ->assertOk()
            ->assertDontSee('name="code"', false)
            ->assertDontSee('value="EQP-001"', false);
    }

    public function test_invalid_category_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/api/equipment', array_merge($this->payload('EQP-NEW'), ['category_id' => 9999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_missing_equipment_returns_404_envelope(): void
    {
        $this->actingAs($this->admin())
            ->deleteJson('/api/equipment/9999')
            ->assertNotFound()
            ->assertJson(['success' => false, 'code' => 'NOT_FOUND']);
    }

    private function viewer(): User
    {
        return User::factory()->create(['role' => UserRole::Viewer]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    private function createEquipment(string $code = 'EQP-001'): Equipment
    {
        return Equipment::query()->create([
            'code' => $code,
            'name' => "Nama {$code}",
            'category_id' => $this->category->id,
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $code, string $name = 'Nama Uji'): array
    {
        return [
            'code' => $code,
            'name' => $name,
            'category_id' => $this->category->id,
            'is_active' => true,
        ];
    }
}
