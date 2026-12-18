<?php

namespace Tests\Feature\Equipment;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Search and filter on GET /api/equipment.
 *
 * Query params are built into the URI on purpose: getJson($uri, $data) sends $data as a
 * JSON body, not as a query string, so it would not exercise the filters.
 */
class EquipmentSearchFilterTest extends TestCase
{
    use RefreshDatabase;

    private Category $electronics;

    private Category $furniture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->electronics = Category::query()->create(['name' => 'Elektronik']);
        $this->furniture = Category::query()->create(['name' => 'Furnitur']);
    }

    public function test_guest_gets_401_when_searching(): void
    {
        $this->getJson('/api/equipment?search=bor')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_admin_search_matches_code_case_insensitively(): void
    {
        $this->seedEquipment();

        $this->listAs($this->admin(), ['search' => 'eqp-002'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'EQP-002');
    }

    /**
     * Viewers cannot see codes, so a code search must not reveal one either.
     */
    public function test_viewer_search_does_not_match_on_code(): void
    {
        $this->seedEquipment();

        $this->list(['search' => 'eqp-002'])
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.total_unfiltered', 3);
    }

    public function test_search_matches_name(): void
    {
        $this->seedEquipment();

        $this->list(['search' => 'GERINDA'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Gerinda Tangan');
    }

    public function test_search_ignores_surrounding_whitespace(): void
    {
        $this->seedEquipment();

        $this->list(['search' => '   bor   '])
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Bor Listrik');
    }

    public function test_blank_search_returns_everything(): void
    {
        $this->seedEquipment();

        $this->list(['search' => '   '])
            ->assertOk()
            ->assertJsonPath('meta.total', 3);
    }

    public function test_search_treats_wildcards_as_literal_characters(): void
    {
        Equipment::query()->create($this->row('EQP-010', 'Kabel 100% Tembaga', $this->electronics));
        Equipment::query()->create($this->row('EQP-011', 'Kabel 1000 Tembaga', $this->electronics));
        Equipment::query()->create($this->row('EQP-012', 'Kabel Serat', $this->electronics));

        // Unescaped, "100%" would also match "1000 ..." because % matches any text.
        $this->list(['search' => '100%'])
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Kabel 100% Tembaga');

        // No code or name contains an underscore, so "_" must match nothing.
        $this->list(['search' => '_'])
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_search_with_no_match_returns_empty_data_and_keeps_total_unfiltered(): void
    {
        $this->seedEquipment();

        $this->list(['search' => 'tidak-ada'])
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.total_unfiltered', 3);
    }

    public function test_total_unfiltered_is_zero_when_there_is_no_equipment(): void
    {
        $this->list()
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.total_unfiltered', 0);
    }

    public function test_filter_by_category(): void
    {
        $this->seedEquipment();

        $this->list(['category_id' => $this->furniture->id])
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Kursi Kantor');
    }

    public function test_filter_by_status(): void
    {
        $this->seedEquipment();

        $this->list(['status' => 'active'])
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->list(['status' => 'inactive'])
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Gerinda Tangan')
            ->assertJsonPath('data.0.is_active', false);

        $this->list(['status' => 'all'])
            ->assertOk()
            ->assertJsonPath('meta.total', 3);
    }

    public function test_search_category_and_status_combine_with_and(): void
    {
        $this->seedEquipment();

        // "Bor" matches EQP-001 (Elektronik, aktif); the inactive filter leaves nothing.
        $this->list(['search' => 'bor', 'category_id' => $this->electronics->id, 'status' => 'inactive'])
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.total_unfiltered', 3);

        $this->list(['search' => 'bor', 'category_id' => $this->electronics->id, 'status' => 'active'])
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Bor Listrik');
    }

    public function test_empty_query_params_are_treated_as_no_filter(): void
    {
        // The browser sends every filter, even when empty: ?search=&category_id=&status=
        $this->seedEquipment();

        $this->actingAs($this->viewer())
            ->getJson('/api/equipment?search=&category_id=&status=')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);
    }

    public function test_pagination_applies_to_filtered_results(): void
    {
        for ($i = 1; $i <= 21; $i++) {
            Equipment::query()->create($this->row(sprintf('BOR-%03d', $i), "Bor {$i}", $this->electronics));
        }
        Equipment::query()->create($this->row('EQP-999', 'Lampu', $this->electronics));

        $this->list(['search' => 'bor', 'page' => 2])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total_unfiltered', 22);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $this->list(['status' => 'dihapus'])
            ->assertUnprocessable()
            ->assertJson(['success' => false, 'code' => 'VALIDATION_FAILED'])
            ->assertJsonValidationErrors(['status']);
    }

    public function test_non_integer_category_is_rejected(): void
    {
        $this->list(['category_id' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_zero_category_is_rejected(): void
    {
        $this->list(['category_id' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_search_longer_than_limit_is_rejected(): void
    {
        $this->list(['search' => str_repeat('a', 101)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['search']);
    }

    public function test_search_at_the_limit_is_accepted(): void
    {
        $this->list(['search' => str_repeat('a', 100)])
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    /**
     * Lists as a viewer, the role the browser list uses by default.
     *
     * @param  array<string, mixed>  $query
     */
    private function list(array $query = []): TestResponse
    {
        return $this->listAs($this->viewer(), $query);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function listAs(User $user, array $query = []): TestResponse
    {
        return $this->actingAs($user)
            ->getJson('/api/equipment'.($query === [] ? '' : '?'.http_build_query($query)));
    }

    private function viewer(): User
    {
        return User::factory()->create(['role' => UserRole::Viewer]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    private function seedEquipment(): void
    {
        Equipment::query()->create($this->row('EQP-001', 'Bor Listrik', $this->electronics, true));
        Equipment::query()->create($this->row('EQP-002', 'Gerinda Tangan', $this->electronics, false));
        Equipment::query()->create($this->row('EQP-003', 'Kursi Kantor', $this->furniture, true));
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $code, string $name, Category $category, bool $isActive = true): array
    {
        return [
            'code' => $code,
            'name' => $name,
            'category_id' => $category->id,
            'is_active' => $isActive,
        ];
    }
}
