<?php

namespace App\Http\Controllers\Web\Gerai;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Ingredient;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Gerai: add-ons (extras) with their own recipe. Which menu items offer an
 * add-on is set on the menu item form.
 */
class AddonController extends Controller
{
    public function index(Request $request, InventoryService $inventory): View
    {
        $tenantId = $request->user()->tenant_id;

        $addons = Addon::query()
            ->where('tenant_id', $tenantId)
            ->with(['ingredients', 'products:id,name'])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('staf.gerai.addon', [
            'tenant' => $request->user()->tenant,
            'addons' => $addons,
            'portions' => $inventory->portions($addons),
            'ingredients' => Ingredient::query()->where('tenant_id', $tenantId)->where('is_active', true)->orderBy('name')->get(),
            'editing' => $request->integer('ubah') ? $addons->firstWhere('id', $request->integer('ubah')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data): void {
            $addon = Addon::query()->create([
                'tenant_id' => $request->user()->tenant_id,
                'name' => $data['name'],
                'price' => $data['price'],
            ]);

            $this->syncRecipe($addon, $data);
        });

        return redirect()->route('gerai.addon.index')->with('status', "Add-on {$data['name']} ditambahkan. Pilih menu yang menawarkannya di halaman Menu.");
    }

    public function update(Request $request, Addon $addon): RedirectResponse
    {
        Gate::authorize('kelola-gerai', $addon);
        $data = $this->validated($request);

        DB::transaction(function () use ($addon, $data): void {
            $addon->update(['name' => $data['name'], 'price' => $data['price']]);
            $this->syncRecipe($addon, $data);
        });

        return redirect()->route('gerai.addon.index')->with('status', "Add-on {$addon->name} disimpan.");
    }

    public function toggleAvailability(Addon $addon): RedirectResponse
    {
        Gate::authorize('kelola-gerai', $addon);
        $addon->update(['is_available' => ! $addon->is_available]);

        return back()->with('status', $addon->is_available ? "Add-on {$addon->name} tersedia lagi." : "Add-on {$addon->name} ditandai habis.");
    }

    public function toggleArchive(Addon $addon): RedirectResponse
    {
        Gate::authorize('kelola-gerai', $addon);
        $addon->update(['is_active' => ! $addon->is_active]);

        return redirect()->route('gerai.addon.index')->with('status', $addon->is_active ? "Add-on {$addon->name} aktif lagi." : "Add-on {$addon->name} diarsipkan.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $tenantId = $request->user()->tenant_id;

        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000'],
            'recipe' => ['array'],
            'recipe.*.ingredient_id' => ['nullable', 'required_with:recipe.*.quantity', 'integer', Rule::exists('ingredients', 'id')->where('tenant_id', $tenantId)],
            'recipe.*.quantity' => ['nullable', 'required_with:recipe.*.ingredient_id', 'integer', 'min:1', 'max:100000'],
        ], [
            'name.required' => 'Isi nama add-on.',
            'price.required' => 'Isi harga add-on dalam rupiah.',
            'recipe.*.quantity.required_with' => 'Isi jumlah per porsi untuk setiap bahan yang dipilih.',
            'recipe.*.ingredient_id.required_with' => 'Pilih bahannya, atau kosongkan jumlahnya.',
            'recipe.*.ingredient_id.exists' => 'Bahan itu bukan milik gerai ini.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncRecipe(Addon $addon, array $data): void
    {
        $addon->ingredients()->sync(collect($data['recipe'] ?? [])
            ->filter(fn (array $row): bool => ! empty($row['ingredient_id']) && ! empty($row['quantity']))
            ->mapWithKeys(fn (array $row): array => [(int) $row['ingredient_id'] => ['quantity' => (int) $row['quantity']]])
            ->all());
    }
}
