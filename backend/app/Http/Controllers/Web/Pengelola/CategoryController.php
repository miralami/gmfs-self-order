<?php

namespace App\Http\Controllers\Web\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengelola: the shared category list gerai pick from (Makanan, Minuman, ...).
 * Deleting a category moves its menu items to another one.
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
        $data = $this->validated($request);

        // Without a number the category goes last, not in front of the others.
        Category::query()->create(['name' => $data['name'], 'sort_order' => $data['sort_order'] ?? (int) Category::query()->max('sort_order') + 1]);

        return back()->with('status', "Kategori {$data['name']} ditambahkan.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validated($request, $category);
        $category->update(['name' => $data['name'], 'sort_order' => $data['sort_order'] ?? $category->sort_order]);

        return back()->with('status', "Kategori {$category->name} disimpan.");
    }

    /**
     * "makanan" and "Makanan" are one category to a customer, so letters do not count.
     *
     * @return array{name: string, sort_order?: int|string|null}
     */
    private function validated(Request $request, ?Category $current = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60', function (string $attribute, mixed $value, Closure $fail) use ($current): void {
                $taken = Category::query()
                    ->when($current, fn ($query) => $query->whereKeyNot($current->id))
                    ->pluck('name')
                    ->contains(fn (string $name): bool => mb_strtolower($name) === mb_strtolower(trim((string) $value)));

                if ($taken) {
                    $fail('Kategori itu sudah ada.');
                }
            }],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
    }

    /**
     * A category in use needs a replacement first: gerai would otherwise have to pick
     * a new category for every menu item by hand.
     */
    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $used = $category->products()->exists();
        $data = $request->validate([
            'pengganti' => [Rule::requiredIf($used), 'nullable', 'integer', Rule::notIn([$category->id]), Rule::exists('categories', 'id')],
        ], ['pengganti.*' => "Kategori {$category->name} masih dipakai. Pilih kategori penggantinya dulu."]);

        $moved = DB::transaction(function () use ($category, $data, $used): int {
            $moved = $used ? $category->products()->update(['category_id' => (int) $data['pengganti']]) : 0;
            $category->delete();

            return $moved;
        });

        return back()->with('status', "Kategori {$category->name} dihapus.".($moved > 0 ? " {$moved} menu dipindahkan." : ''));
    }
}
