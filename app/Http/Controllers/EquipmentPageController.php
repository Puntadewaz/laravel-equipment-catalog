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
 * Access is enforced by route middleware (`auth` for pages, `can:` for
 * create/edit), not by the controller.
 */
class EquipmentPageController extends Controller
{
    public function index(Request $request): View
    {
        return view('equipment.index', [
            'canManage' => $request->user()->can('create', Equipment::class),
        ]);
    }

    public function create(): View
    {
        return view('equipment.form', [
            'mode' => 'create',
            'equipment' => null,
            'categories' => $this->categories(),
        ]);
    }

    public function edit(Equipment $equipment): View
    {
        return view('equipment.form', [
            'mode' => 'edit',
            'equipment' => $equipment,
            'categories' => $this->categories(),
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
