<?php

namespace App\Http\Controllers\Web\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengelola: the shared category list gerai pick from (Makanan, Minuman, ...).
 * Deleting a category only leaves its menu items uncategorised.
 */
class CategoryController extends Controller
{
    public function index(): View
    {
        return view('staf.pengelola.kategori', [
            'categories' => Category::query()->withCount('products')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('categories', 'name')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], ['name.unique' => 'Kategori itu sudah ada.']);

        Category::query()->create(['name' => $data['name'], 'sort_order' => $data['sort_order'] ?? 0]);

        return back()->with('status', "Kategori {$data['name']} ditambahkan.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('categories', 'name')->ignore($category->id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $category->update(['name' => $data['name'], 'sort_order' => $data['sort_order'] ?? 0]);

        return back()->with('status', "Kategori {$category->name} disimpan.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        return back()->with('status', "Kategori {$name} dihapus. Menunya kini tanpa kategori.");
    }
}
