<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function __construct(private readonly InventoryService $inventory) {}

    /**
     * Build a server-side quote. The client only sends product ids, quantities
     * and (optionally) add-on ids; every price and gerai comes from the database.
     * An add-on is accepted only if the gerai offers it on that menu item.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string, addon_ids?: array<int, int|string>}>  $items
     * @return array{items: array<int, array<string, mixed>>, tenant_totals: array<int, int>, grand_total: int}
     *
     * @throws ValidationException
     */
    public function quote(array $items): array
    {
        $productMap = Product::query()
            ->with(['tenant:id,name', 'outlet:id,name', 'addons'])
            ->whereIn('id', collect($items)->pluck('product_id'))
            ->where('is_active', true)
            ->whereHas('tenant', fn ($query) => $query->where('is_active', true))
            ->get()
            ->keyBy('id');

        $lineItems = [];
        $tenantTotals = [];
        $grandTotal = 0;

        foreach ($items as $item) {
            $product = $productMap->get($item['product_id']);

            if (! $product) {
                throw ValidationException::withMessages([
                    'items' => "Product {$item['product_id']} is unavailable.",
                ]);
            }

            if (! $product->is_available) {
                throw ValidationException::withMessages([
                    'items' => "{$product->name} sedang habis.",
                ]);
            }

            $addons = $this->addonsFor($product, $item['addon_ids'] ?? []);
            $addonsAmount = array_sum(array_column($addons, 'price'));
            $quantity = (int) $item['quantity'];
            $lineTotal = ($product->price + $addonsAmount) * $quantity;
            $grandTotal += $lineTotal;

            $tenantTotals[$product->tenant_id] = ($tenantTotals[$product->tenant_id] ?? 0) + $lineTotal;

            $lineItems[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'tenant_id' => $product->tenant_id,
                'tenant_name' => $product->tenant->name,
                'outlet_id' => $product->outlet_id,
                'outlet_name' => $product->outlet->name,
                'unit_price' => $product->price,
                'addons' => $addons,
                'addons_amount' => $addonsAmount,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
            ];
        }

        $this->inventory->assertAvailable($lineItems);

        return [
            'items' => $lineItems,
            'tenant_totals' => $tenantTotals,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * @param  array<int, int|string>  $addonIds
     * @return array<int, array{addon_id: int, name: string, price: int}>
     *
     * @throws ValidationException
     */
    private function addonsFor(Product $product, array $addonIds): array
    {
        $addons = [];

        foreach (collect($addonIds)->map(fn ($id): int => (int) $id)->unique()->sort()->values() as $addonId) {
            /** @var Addon|null $addon */
            $addon = $product->addons->firstWhere('id', $addonId);

            if ($addon === null || ! $addon->is_active || $addon->tenant_id !== $product->tenant_id) {
                throw ValidationException::withMessages([
                    'items' => "Add-on itu tidak tersedia untuk {$product->name}.",
                ]);
            }

            if (! $addon->is_available) {
                throw ValidationException::withMessages([
                    'items' => "Add-on {$addon->name} untuk {$product->name} sedang habis.",
                ]);
            }

            $addons[] = ['addon_id' => $addon->id, 'name' => $addon->name, 'price' => $addon->price];
        }

        return $addons;
    }
}
