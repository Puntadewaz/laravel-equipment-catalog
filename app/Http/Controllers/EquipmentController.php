<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListEquipmentRequest;
use App\Http\Requests\StoreEquipmentRequest;
use App\Http\Requests\UpdateEquipmentRequest;
use App\Http\Resources\EquipmentResource;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Access is enforced by route middleware (`auth` for reads, `can:` for writes),
 * not by the controller. Keep it that way when adding routes.
 *
 * Who may see the code is decided by EquipmentResource and the search scope, not here.
 */
class EquipmentController extends Controller
{
    private const PER_PAGE = 20;

    /**
     * `total` counts rows matching the filters. `total_unfiltered` counts all rows,
     * so the client can tell "no data yet" apart from "no match for these filters".
     * `stats` holds the overview counts shown above the list. It is not filtered.
     */
    public function index(ListEquipmentRequest $request): JsonResponse
    {
        $canSeeCode = $request->user()->can('viewCode', Equipment::class);

        $paginator = Equipment::query()
            ->with('category:id,name')
            ->when($request->searchTerm(), fn ($query, string $term) => $query->search($term, $canSeeCode))
            ->when($request->categoryId(), fn ($query, int $categoryId) => $query->inCategory($categoryId))
            ->withStatus($request->status())
            ->orderBy('code')
            ->paginate(self::PER_PAGE);

        $stats = $this->stats();

        return ApiResponse::success(
            'Daftar peralatan berhasil dimuat.',
            $paginator->getCollection()
                ->map(fn (Equipment $item) => EquipmentResource::make($item)->resolve($request))
                ->values(),
            [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'total_unfiltered' => $stats['total'],
                'stats' => $stats,
            ],
        );
    }

    public function store(StoreEquipmentRequest $request): JsonResponse
    {
        $equipment = Equipment::query()->create($request->validated());
        $equipment->load('category:id,name');

        return ApiResponse::success(
            'Peralatan berhasil ditambahkan.',
            EquipmentResource::make($equipment)->resolve($request),
            status: 201,
        );
    }

    public function update(UpdateEquipmentRequest $request, Equipment $equipment): JsonResponse
    {
        $equipment->update($request->validated());
        $equipment->load('category:id,name');

        return ApiResponse::success(
            'Peralatan berhasil diperbarui.',
            EquipmentResource::make($equipment)->resolve($request),
        );
    }

    public function destroy(Equipment $equipment): JsonResponse
    {
        $equipment->delete();

        return ApiResponse::success('Peralatan berhasil dihapus.');
    }

    /**
     * One aggregate query for the equipment counts, plus one count for categories.
     *
     * @return array{total: int, active: int, inactive: int, categories: int}
     */
    private function stats(): array
    {
        $counts = Equipment::query()
            ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN is_active THEN 1 ELSE 0 END) AS active')
            ->first();

        $total = (int) $counts->total;
        $active = (int) $counts->active;

        return [
            'total' => $total,
            'active' => $active,
            'inactive' => $total - $active,
            'categories' => Category::query()->count(),
        ];
    }
}
