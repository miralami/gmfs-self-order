<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Checkout;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ingredient-based stock.
 *
 * A menu item or add-on with a recipe uses whole-number amounts of ingredients
 * per portion. Stock is taken when the checkout is created (inside the same
 * transaction), so two customers can never both get the last portion, and it is
 * given back when the checkout expires unpaid. Every change is a ledger row.
 * A menu item without a recipe has no stock limit; only its manual "habis"
 * switch applies.
 */
class InventoryService
{
    /**
     * Ingredient needs of a quoted cart, summed per ingredient across all lines.
     *
     * @param  array<int, array<string, mixed>>  $quoteItems  CartService::quote()['items']
     * @return array<int, array{need: int, used_by: array<int, string>}> keyed by ingredient id
     */
    public function needsFor(array $quoteItems): array
    {
        $productIds = collect($quoteItems)->pluck('product_id')->unique();
        $addonIds = collect($quoteItems)->pluck('addons')->flatten(1)->pluck('addon_id')->unique();

        $productRecipes = Product::query()->with('ingredients')->whereIn('id', $productIds)->get()->keyBy('id');
        $addonRecipes = Addon::query()->with('ingredients')->whereIn('id', $addonIds)->get()->keyBy('id');

        $needs = [];

        foreach ($quoteItems as $item) {
            $quantity = (int) $item['quantity'];

            foreach ($productRecipes->get($item['product_id'])?->ingredients ?? [] as $ingredient) {
                $this->addNeed($needs, $ingredient->id, $ingredient->pivot->quantity * $quantity, $item['product_name']);
            }

            foreach ($item['addons'] ?? [] as $addon) {
                foreach ($addonRecipes->get($addon['addon_id'])?->ingredients ?? [] as $ingredient) {
                    $this->addNeed($needs, $ingredient->id, $ingredient->pivot->quantity * $quantity, $addon['name'].' ('.$item['product_name'].')');
                }
            }
        }

        ksort($needs);

        return $needs;
    }

    /**
     * Take the stock for a new checkout. Must run inside the checkout transaction.
     *
     * @param  array<int, array<string, mixed>>  $quoteItems
     *
     * @throws ValidationException when an ingredient does not have enough stock
     */
    public function reserve(Checkout $checkout, array $quoteItems): void
    {
        $needs = $this->needsFor($quoteItems);

        if ($needs === []) {
            return;
        }

        // Lock in id order so two checkouts can never wait on each other.
        $ingredients = Ingredient::query()
            ->whereIn('id', array_keys($needs))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $short = collect($needs)
            ->filter(fn (array $need, int $id): bool => $this->usableStock($ingredients->get($id)) < $need['need'])
            ->flatMap(fn (array $need): array => $need['used_by'])
            ->unique()
            ->values();

        if ($short->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Stok tidak cukup untuk: '.$short->join(', ', ' dan ').'. Kurangi jumlah atau pilih menu lain.',
            ]);
        }

        foreach ($needs as $id => $need) {
            $ingredient = $ingredients->get($id);
            $ingredient->decrement('stock', $need['need']);

            InventoryMovement::query()->create([
                'ingredient_id' => $id,
                'checkout_id' => $checkout->id,
                'change' => -$need['need'],
                'stock_after' => $ingredient->stock,
                'reason' => InventoryMovement::REASON_ORDER,
            ]);
        }
    }

    /**
     * Give back the stock of a checkout that closed unpaid. Safe to call twice:
     * it only acts when the checkout took stock and has not been released yet.
     * Must run inside the transaction that closes the checkout.
     */
    public function release(Checkout $checkout): void
    {
        $taken = InventoryMovement::query()
            ->where('checkout_id', $checkout->id)
            ->where('reason', InventoryMovement::REASON_ORDER)
            ->get();

        $alreadyReleased = InventoryMovement::query()
            ->where('checkout_id', $checkout->id)
            ->where('reason', InventoryMovement::REASON_RELEASE)
            ->exists();

        if ($taken->isEmpty() || $alreadyReleased) {
            return;
        }

        $amounts = $taken->groupBy('ingredient_id')
            ->map(fn (Collection $rows): int => -(int) $rows->sum('change'))
            ->sortKeys();

        $ingredients = Ingredient::query()
            ->whereIn('id', $amounts->keys())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($amounts as $id => $amount) {
            $ingredient = $ingredients->get($id);
            $ingredient->increment('stock', $amount);

            InventoryMovement::query()->create([
                'ingredient_id' => $id,
                'checkout_id' => $checkout->id,
                'change' => $amount,
                'stock_after' => $ingredient->stock,
                'reason' => InventoryMovement::REASON_RELEASE,
            ]);
        }
    }

    /**
     * Restock (+) or correct (set) one ingredient, by a gerai user.
     */
    public function adjust(Ingredient $ingredient, string $reason, int $amount, User $user, ?string $note = null): Ingredient
    {
        return DB::transaction(function () use ($ingredient, $reason, $amount, $user, $note): Ingredient {
            $locked = Ingredient::query()->whereKey($ingredient->id)->lockForUpdate()->firstOrFail();

            $newStock = $reason === InventoryMovement::REASON_RESTOCK
                ? $locked->stock + max(0, $amount)
                : max(0, $amount);

            $change = $newStock - $locked->stock;
            $locked->update(['stock' => $newStock]);

            InventoryMovement::query()->create([
                'ingredient_id' => $locked->id,
                'user_id' => $user->id,
                'change' => $change,
                'stock_after' => $newStock,
                'reason' => $reason,
                'note' => $note,
            ]);

            return $locked;
        });
    }

    /**
     * How many portions of each product and add-on the current stock allows.
     * null means no limit (no recipe). Pass products and add-ons in separate
     * calls (the result is keyed by id). Each needs its `ingredients` loaded.
     *
     * @param  iterable<Product|Addon>  $items
     * @return array<int, array{portions: int|null, short: array<int, string>}> keyed by model id
     */
    public function portions(iterable $items): array
    {
        $result = [];

        foreach ($items as $item) {
            $portions = null;
            $short = [];

            foreach ($item->ingredients as $ingredient) {
                $per = max(1, (int) $ingredient->pivot->quantity);
                $possible = intdiv($ingredient->is_active ? $ingredient->stock : 0, $per);
                $portions = $portions === null ? $possible : min($portions, $possible);

                if ($possible === 0) {
                    $short[] = $ingredient->name;
                }
            }

            $result[$item->id] = ['portions' => $portions, 'short' => $short];
        }

        return $result;
    }

    /**
     * Throw when the current stock cannot cover a quoted cart. A read-only
     * pre-check for the cart and review pages; reserve() is the binding check.
     *
     * @param  array<int, array<string, mixed>>  $quoteItems
     *
     * @throws ValidationException
     */
    public function assertAvailable(array $quoteItems): void
    {
        $needs = $this->needsFor($quoteItems);

        if ($needs === []) {
            return;
        }

        $ingredients = Ingredient::query()->whereIn('id', array_keys($needs))->get()->keyBy('id');

        $short = collect($needs)
            ->filter(fn (array $need, int $id): bool => $this->usableStock($ingredients->get($id)) < $need['need'])
            ->flatMap(fn (array $need): array => $need['used_by'])
            ->unique()
            ->values();

        if ($short->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Stok tidak cukup untuk: '.$short->join(', ', ' dan ').'. Kurangi jumlah atau pilih menu lain.',
            ]);
        }
    }

    private function usableStock(?Ingredient $ingredient): int
    {
        return $ingredient !== null && $ingredient->is_active ? $ingredient->stock : 0;
    }

    /**
     * @param  array<int, array{need: int, used_by: array<int, string>}>  $needs
     */
    private function addNeed(array &$needs, int $ingredientId, int $amount, string $usedBy): void
    {
        $needs[$ingredientId] ??= ['need' => 0, 'used_by' => []];
        $needs[$ingredientId]['need'] += $amount;

        if (! in_array($usedBy, $needs[$ingredientId]['used_by'], true)) {
            $needs[$ingredientId]['used_by'][] = $usedBy;
        }
    }
}
