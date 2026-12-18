<?php

namespace Tests\Feature\Categories;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/categories')->assertRedirect('/login');
    }

    public function test_viewer_can_read_the_list_without_manage_actions(): void
    {
        Category::query()->create(['name' => 'Elektronik']);

        $this->actingAs($this->viewer())
            ->get('/categories')
            ->assertOk()
            ->assertSee('Elektronik')
            ->assertDontSee('Tambah kategori')
            ->assertDontSee('data-confirm', false);
    }

    public function test_viewer_gets_403_on_create_page(): void
    {
        $this->actingAs($this->viewer())->get('/categories/create')->assertForbidden();
    }

    public function test_viewer_gets_403_on_every_write_and_nothing_changes(): void
    {
        $category = Category::query()->create(['name' => 'Elektronik']);
        $viewer = $this->viewer();

        $this->actingAs($viewer)->post('/categories', ['name' => 'Baru'])->assertForbidden();
        $this->actingAs($viewer)->put("/categories/{$category->id}", ['name' => 'Diubah'])->assertForbidden();
        $this->actingAs($viewer)->delete("/categories/{$category->id}")->assertForbidden();
        $this->actingAs($viewer)->get("/categories/{$category->id}/edit")->assertForbidden();

        $this->assertDatabaseMissing('categories', ['name' => 'Baru']);
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Elektronik']);
    }

    public function test_admin_sees_manage_actions(): void
    {
        Category::query()->create(['name' => 'Elektronik']);

        $this->actingAs($this->admin())
            ->get('/categories')
            ->assertOk()
            ->assertSee('Tambah kategori')
            ->assertSee('data-confirm', false);
    }

    public function test_admin_can_create_a_category_with_a_trimmed_name(): void
    {
        $this->actingAs($this->admin())
            ->post('/categories', ['name' => '  Kendaraan  '])
            ->assertRedirect('/categories')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('categories', ['name' => 'Kendaraan']);
    }

    public function test_duplicate_name_is_rejected_on_create(): void
    {
        Category::query()->create(['name' => 'Elektronik']);

        $this->actingAs($this->admin())
            ->post('/categories', ['name' => 'Elektronik'])
            ->assertSessionHasErrors(['name' => 'Nama kategori sudah dipakai.']);

        $this->assertSame(1, Category::query()->count());
    }

    public function test_name_is_required_and_limited_to_100_characters(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/categories', ['name' => '   '])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post('/categories', ['name' => str_repeat('a', 101)])->assertSessionHasErrors('name');

        $this->assertSame(0, Category::query()->count());
    }

    public function test_admin_can_save_without_changing_the_name(): void
    {
        $category = Category::query()->create(['name' => 'Elektronik']);

        $this->actingAs($this->admin())
            ->put("/categories/{$category->id}", ['name' => 'Elektronik'])
            ->assertRedirect('/categories')
            ->assertSessionHasNoErrors();
    }

    public function test_admin_cannot_rename_to_an_existing_name(): void
    {
        Category::query()->create(['name' => 'Elektronik']);
        $furniture = Category::query()->create(['name' => 'Furnitur']);

        $this->actingAs($this->admin())
            ->put("/categories/{$furniture->id}", ['name' => 'Elektronik'])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseHas('categories', ['id' => $furniture->id, 'name' => 'Furnitur']);
    }

    public function test_admin_can_delete_an_unused_category(): void
    {
        $category = Category::query()->create(['name' => 'Kosong']);

        $this->actingAs($this->admin())
            ->delete("/categories/{$category->id}")
            ->assertRedirect('/categories')
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $category = Category::query()->create(['name' => 'Elektronik']);
        Equipment::query()->create([
            'code' => 'EQP-001',
            'name' => 'Laptop',
            'category_id' => $category->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin())
            ->delete("/categories/{$category->id}")
            ->assertRedirect('/categories')
            ->assertSessionHas('error', 'Kategori tidak bisa dihapus karena masih dipakai 1 peralatan. Pindahkan peralatan tersebut ke kategori lain terlebih dahulu.');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('equipment', ['code' => 'EQP-001', 'category_id' => $category->id]);
    }

    private function viewer(): User
    {
        return User::factory()->create(['role' => UserRole::Viewer]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }
}
