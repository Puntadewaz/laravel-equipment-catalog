<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Blade pages for equipment. The list page loads its data from the JSON API
 * (/api/equipment) over HTTP; this controller only renders the shell.
 *
 * Access: the create page is guarded by route middleware (`can:create`). The edit
 * page is open to any signed-in user; users who cannot update get it rendered
 * read-only, and without the code field. Writes are still rejected by the API routes.
 */
class EquipmentPageController extends Controller
{
    public function index(Request $request): View
    {
        return view('equipment.index', [
            'canManage' => $request->user()->can('create', Equipment::class),
            'canSeeCode' => $request->user()->can('viewCode', Equipment::class),
            'categories' => $this->categories(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('equipment.form', [
            'mode' => 'create',
            'equipment' => null,
            'categories' => $this->categories(),
            'readonly' => false,
            'canSeeCode' => $request->user()->can('viewCode', Equipment::class),
        ]);
    }

    public function edit(Request $request, Equipment $equipment): View
    {
        return view('equipment.form', [
            'mode' => 'edit',
            'equipment' => $equipment,
            'categories' => $this->categories(),
            'readonly' => $request->user()->cannot('update', $equipment),
            'canSeeCode' => $request->user()->can('viewCode', Equipment::class),
        ]);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Category>
     */
    private function categories(): \Illuminate\Database\Eloquent\Collection
    {
        return Category::query()->orderBy('name')->get(['id', 'name']);
    }
}
