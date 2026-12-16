<?php

namespace Tests\Feature\Equipment;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentPagesTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::query()->create(['name' => 'Elektronik']);
    }

    public function test_guest_is_redirected_to_login_from_list_page(): void
    {
        $this->get('/equipment')->assertRedirect('/login');
    }

    public function test_guest_is_redirected_to_login_from_create_page(): void
    {
        $this->get('/equipment/create')->assertRedirect('/login');
    }

    public function test_viewer_sees_list_without_manage_actions(): void
    {
        $this->actingAs($this->viewer())
            ->get('/equipment')
            ->assertOk()
            ->assertSee('data-can-manage="0"', false)
            ->assertDontSee('Tambah peralatan')
            ->assertDontSee('data-delete-dialog', false)
            ->assertDontSee('>Aksi<', false);
    }

    public function test_list_page_fetches_data_from_the_json_api(): void
    {
        $this->actingAs($this->viewer())
            ->get('/equipment')
            ->assertOk()
            ->assertSee('data-api-url="'.url('/api/equipment').'"', false);
    }

    public function test_admin_sees_manage_actions_on_list(): void
    {
        $this->actingAs($this->admin())
            ->get('/equipment')
            ->assertOk()
            ->assertSee('data-can-manage="1"', false)
            ->assertSee('Tambah peralatan')
            ->assertSee('data-delete-dialog', false);
    }

    public function test_viewer_gets_403_on_create_page(): void
    {
        $this->actingAs($this->viewer())->get('/equipment/create')->assertForbidden();
    }

    public function test_viewer_gets_403_on_edit_page(): void
    {
        $item = $this->createEquipment('EQP-001');

        $this->actingAs($this->viewer())->get("/equipment/{$item->id}/edit")->assertForbidden();
    }

    public function test_admin_sees_create_form_with_category_options(): void
    {
        Category::query()->create(['name' => 'Furnitur']);

        $this->actingAs($this->admin())
            ->get('/equipment/create')
            ->assertOk()
            ->assertSee('data-mode="create"', false)
            ->assertSee('data-api-method="POST"', false)
            ->assertSee('Elektronik')
            ->assertSee('Furnitur');
    }

    public function test_admin_sees_edit_form_prefilled_with_item(): void
    {
        $item = $this->createEquipment('EQP-042');

        $this->actingAs($this->admin())
            ->get("/equipment/{$item->id}/edit")
            ->assertOk()
            ->assertSee('data-mode="edit"', false)
            ->assertSee('data-api-method="PUT"', false)
            ->assertSee('data-api-url="'.url("/api/equipment/{$item->id}").'"', false)
            ->assertSee('value="EQP-042"', false)
            ->assertSee('Nama EQP-042');
    }

    public function test_edit_page_returns_404_for_unknown_item(): void
    {
        $this->actingAs($this->admin())->get('/equipment/9999/edit')->assertNotFound();
    }

    private function viewer(): User
    {
        return User::query()->create([
            'name' => 'Viewer',
            'email' => 'viewer@example.test',
            'password' => 'password',
            'role' => UserRole::Viewer,
        ]);
    }

    private function admin(): User
    {
        return User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
            'role' => UserRole::Admin,
        ]);
    }

    private function createEquipment(string $code): Equipment
    {
        return Equipment::query()->create([
            'code' => $code,
            'name' => "Nama {$code}",
            'category_id' => $this->category->id,
            'is_active' => true,
        ]);
    }
}
