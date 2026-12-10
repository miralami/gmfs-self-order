<?php

namespace App\Http\Controllers\Web\Gerai;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Gerai: raw-material stock. Restock adds, correction sets the counted amount;
 * both are written to the ledger with the user and a note.
 */
class IngredientController extends Controller
{
    public function index(Request $request): View
    {
        $tenantId = $request->user()->tenant_id;

        return view('staf.gerai.bahan', [
            'tenant' => $request->user()->tenant,
            'ingredients' => Ingredient::query()
                ->where('tenant_id', $tenantId)
                ->withCount(['movements'])
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),
            'usage' => $this->usage($tenantId),
            'units' => Ingredient::UNITS,
        ]);
    }

    /**
     * How many active menu items and add-ons use each ingredient.
     *
     * @return array<int, int>
     */
    private function usage(int $tenantId): array
    {
        $count = fn (string $pivot, string $table, string $key) => DB::table($pivot)
            ->join($table, "{$table}.id", '=', "{$pivot}.{$key}")
            ->where("{$table}.tenant_id", $tenantId)
            ->where("{$table}.is_active", true)
            ->selectRaw("{$pivot}.ingredient_id, count(*) as uses")
            ->groupBy("{$pivot}.ingredient_id")
            ->pluck('uses', 'ingredient_id');

        $usage = [];

        foreach ([$count('product_ingredients', 'products', 'product_id'), $count('addon_ingredients', 'addons', 'addon_id')] as $part) {
            foreach ($part as $id => $uses) {
                $usage[$id] = ($usage[$id] ?? 0) + (int) $uses;
            }
        }

        return $usage;
    }

    public function store(Request $request, InventoryService $inventory): RedirectResponse
    {
        $tenantId = $request->user()->tenant_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('ingredients', 'name')->where('tenant_id', $tenantId)],
            'unit' => ['required', Rule::in(Ingredient::UNITS)],
            'stock' => ['required', 'integer', 'min:0', 'max:10000000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:10000000'],
        ], [
            'name.unique' => 'Bahan dengan nama itu sudah ada.',
        ]);

        $ingredient = Ingredient::query()->create([
            'tenant_id' => $tenantId,
            'name' => $data['name'],
            'unit' => $data['unit'],
            'stock' => 0,
            'low_stock_threshold' => $data['low_stock_threshold'],
        ]);

        if ($data['stock'] > 0) {
            $inventory->adjust($ingredient, InventoryMovement::REASON_RESTOCK, $data['stock'], $request->user(), 'Stok awal');
        }

        return redirect()->route('gerai.bahan.index')->with('status', "Bahan {$data['name']} ditambahkan.");
    }

    public function update(Request $request, Ingredient $ingredient): RedirectResponse
    {
        Gate::authorize('kelola-gerai', $ingredient);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('ingredients', 'name')->where('tenant_id', $ingredient->tenant_id)->ignore($ingredient->id)],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:10000000'],
        ]);

        $ingredient->update($data);

        return back()->with('status', "Bahan {$ingredient->name} disimpan.");
    }

    /**
     * Restock (tambah) or correction (hitung ulang).
     */
    public function adjust(Request $request, Ingredient $ingredient, InventoryService $inventory): RedirectResponse
    {
        Gate::authorize('kelola-gerai', $ingredient);
        $data = $request->validate([
            'reason' => ['required', Rule::in([InventoryMovement::REASON_RESTOCK, InventoryMovement::REASON_CORRECTION])],
            'amount' => ['required', 'integer', 'min:0', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:200'],
        ], [
            'amount.required' => 'Isi jumlahnya.',
        ]);

        $updated = $inventory->adjust($ingredient, $data['reason'], (int) $data['amount'], $request->user(), $data['note'] ?? null);

        return back()->with('status', "Stok {$updated->name} sekarang {$updated->stock} {$updated->unit}.");
    }

    public function toggleArchive(Ingredient $ingredient): RedirectResponse
    {
        Gate::authorize('kelola-gerai', $ingredient);
        $ingredient->update(['is_active' => ! $ingredient->is_active]);

        return back()->with('status', $ingredient->is_active
            ? "Bahan {$ingredient->name} aktif lagi."
            : "Bahan {$ingredient->name} diarsipkan. Menu yang memakainya ikut habis sampai bahan diaktifkan lagi.");
    }

    public function history(Request $request, Ingredient $ingredient): View
    {
        Gate::authorize('kelola-gerai', $ingredient);

        return view('staf.gerai.bahan-riwayat', [
            'tenant' => $request->user()->tenant,
            'ingredient' => $ingredient,
            'movements' => $ingredient->movements()->with('user:id,name')->latest('id')->paginate(30),
        ]);
    }
}
