<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListEquipmentRequest;
use App\Http\Requests\StoreEquipmentRequest;
use App\Http\Requests\UpdateEquipmentRequest;
use App\Models\Equipment;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Access is enforced by route middleware (`auth` for reads, `can:` for writes),
 * not by the controller. Keep it that way when adding routes.
 */
class EquipmentController extends Controller
{
    private const PER_PAGE = 20;

    /**
     * `total` counts rows matching the filters. `total_unfiltered` counts all rows,
     * so the client can tell "no data yet" apart from "no match for these filters".
     */
    public function index(ListEquipmentRequest $request): JsonResponse
    {
        $paginator = Equipment::query()
            ->with('category:id,name')
            ->when($request->searchTerm(), fn ($query, string $term) => $query->search($term))
            ->when($request->categoryId(), fn ($query, int $categoryId) => $query->inCategory($categoryId))
            ->withStatus($request->status())
            ->orderBy('code')
            ->paginate(self::PER_PAGE);

        return ApiResponse::success(
            'Daftar peralatan berhasil dimuat.',
            $paginator->getCollection()->map(fn (Equipment $item) => $this->present($item))->values(),
            [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'total_unfiltered' => Equipment::query()->count(),
            ],
        );
    }

    public function store(StoreEquipmentRequest $request): JsonResponse
    {
        $equipment = Equipment::query()->create($request->validated());
        $equipment->load('category:id,name');

        return ApiResponse::success('Peralatan berhasil ditambahkan.', $this->present($equipment), status: 201);
    }

    public function update(UpdateEquipmentRequest $request, Equipment $equipment): JsonResponse
    {
        $equipment->update($request->validated());
        $equipment->load('category:id,name');

        return ApiResponse::success('Peralatan berhasil diperbarui.', $this->present($equipment));
    }

    public function destroy(Equipment $equipment): JsonResponse
    {
        $equipment->delete();

        return ApiResponse::success('Peralatan berhasil dihapus.');
    }

    /**
     * @return array{id: int, code: string, name: string, category: array{id: int, name: string}|null, is_active: bool}
     */
    private function present(Equipment $equipment): array
    {
        return [
            'id' => $equipment->id,
            'code' => $equipment->code,
            'name' => $equipment->name,
            'category' => $equipment->category
                ? ['id' => $equipment->category->id, 'name' => $equipment->category->name]
                : null,
            'is_active' => $equipment->is_active,
        ];
    }
}
