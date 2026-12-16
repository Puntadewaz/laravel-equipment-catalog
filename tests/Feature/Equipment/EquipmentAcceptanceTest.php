<?php

namespace Tests\Feature\Equipment;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tes penerimaan wajib (AFO-214).
 *
 * Acuan: tiga perilaku yang diminta di dokumen tes. Write dilakukan lewat
 * REST API (`/api/equipment`) sesuai implementasi. Tes ini tidak mengikat
 * lokasi route atau bentuk envelope JSON selain yang dicek di bawah.
 */
class EquipmentAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::query()->create(['name' => 'Elektronik']);
    }

    /**
     * 1. Viewer tidak bisa mengubah data via backend (403).
     */
    public function test_viewer_cannot_change_equipment_via_backend(): void
    {
        $viewer = $this->userWithRole(UserRole::Viewer);
        $item = $this->createEquipment('EQP-001', 'Bor Listrik');
        $countBefore = Equipment::query()->count();

        $this->actingAs($viewer)
            ->postJson('/api/equipment', $this->payload('EQP-BARU', 'Gerinda'))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->putJson("/api/equipment/{$item->id}", $this->payload('EQP-001', 'Diubah Viewer'))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->deleteJson("/api/equipment/{$item->id}")
            ->assertForbidden();

        // Tidak ada insert, update, maupun delete yang lolos.
        $this->assertSame($countBefore, Equipment::query()->count());
        $this->assertDatabaseHas('equipment', ['id' => $item->id, 'name' => 'Bor Listrik']);
        $this->assertDatabaseMissing('equipment', ['code' => 'EQP-BARU']);
    }

    /**
     * 2. Tambah dengan kode duplikat ditolak (validation error).
     */
    public function test_adding_equipment_with_duplicate_code_is_rejected(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $this->createEquipment('EQP-001', 'Bor Listrik');
        $countBefore = Equipment::query()->count();

        $this->actingAs($admin)
            ->postJson('/api/equipment', $this->payload('EQP-001', 'Duplikat'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        $this->assertSame($countBefore, Equipment::query()->count());
        $this->assertDatabaseMissing('equipment', ['name' => 'Duplikat']);
    }

    /**
     * 3. Update tanpa mengganti kode berhasil.
     */
    public function test_updating_without_changing_code_succeeds(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $item = $this->createEquipment('EQP-001', 'Bor Listrik');

        $this->actingAs($admin)
            ->putJson("/api/equipment/{$item->id}", $this->payload('EQP-001', 'Bor Listrik Baru'))
            ->assertOk()
            ->assertJsonPath('data.code', 'EQP-001')
            ->assertJsonPath('data.name', 'Bor Listrik Baru');

        $this->assertDatabaseHas('equipment', [
            'id' => $item->id,
            'code' => 'EQP-001',
            'name' => 'Bor Listrik Baru',
        ]);
    }

    private function userWithRole(UserRole $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function createEquipment(string $code, string $name): Equipment
    {
        return Equipment::query()->create([
            'code' => $code,
            'name' => $name,
            'category_id' => $this->category->id,
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $code, string $name): array
    {
        return [
            'code' => $code,
            'name' => $name,
            'category_id' => $this->category->id,
            'is_active' => true,
        ];
    }
}
