<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;

/**
 * Category pages. Reading is open to every signed-in user (route `auth`).
 * Writing is restricted by route middleware `can:categories.manage`, so viewers get 403 on the backend.
 */
class CategoryController extends Controller
{
    /**
     * SQLSTATE for a foreign key violation. Equipment FK is restrictOnDelete, so the database
     * also refuses the delete when a row is added between our check and the delete.
     */
    private const FOREIGN_KEY_VIOLATION = '23000';

    public function index(): View
    {
        return view('categories.index', [
            'categories' => Category::query()->withCount('equipment')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('categories.form', ['category' => null]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::query()->create($request->validated());

        return redirect()->route('categories.index')->with('status', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        return view('categories.form', ['category' => $category]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('categories.index')->with('status', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $inUse = $category->equipment()->count();

        if ($inUse > 0) {
            return $this->blockedDelete("Kategori tidak bisa dihapus karena masih dipakai {$inUse} peralatan. Pindahkan peralatan tersebut ke kategori lain terlebih dahulu.");
        }

        try {
            $category->delete();
        } catch (QueryException $e) {
            if ($e->getCode() !== self::FOREIGN_KEY_VIOLATION) {
                throw $e;
            }

            return $this->blockedDelete('Kategori tidak bisa dihapus karena masih dipakai peralatan.');
        }

        return redirect()->route('categories.index')->with('status', 'Kategori berhasil dihapus.');
    }

    private function blockedDelete(string $message): RedirectResponse
    {
        return redirect()->route('categories.index')->with('error', $message);
    }
}
