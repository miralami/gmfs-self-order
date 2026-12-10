<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * PLACEHOLDER demo data for menu management and ingredient stock, so the
 * scenarios can be shown at once (replace with field data, PLAN P0-02):
 *
 * - Burger Bakar: burgers use buns and patties; add-on "Keju" uses cheese
 *   slices whose stock is 0, so Keju shows "habis" while the burger is still
 *   orderable; add-on "Telur" is available.
 * - Ayam Geprek Juara: rice and chicken in grams/pcs, an add-on without stock.
 * - Bar GMFS: tea by the millilitre.
 * Every other item has no recipe, so only its manual "habis" switch applies.
 */
class MenuInventorySeeder extends Seeder
{
    public function run(): void
    {
        $food = Category::query()->create(['name' => 'Makanan', 'sort_order' => 1]);
        $drink = Category::query()->create(['name' => 'Minuman', 'sort_order' => 2]);
        $snack = Category::query()->create(['name' => 'Camilan', 'sort_order' => 3]);

        $drinkWords = ['Es ', 'Kopi', 'Jus', 'Air', 'Teh'];
        $snackWords = ['Kentang', 'Siomay', 'Hakau', 'Martabak', 'Pangsit'];

        foreach (Product::query()->get() as $product) {
            $category = collect($drinkWords)->contains(fn ($word) => str_contains($product->name, $word)) ? $drink
                : (collect($snackWords)->contains(fn ($word) => str_contains($product->name, $word)) ? $snack : $food);
            $product->update(['category_id' => $category->id]);
        }

        $this->burgerBakar();
        $this->ayamGeprek();
        $this->bar();
    }

    private function burgerBakar(): void
    {
        $tenant = Tenant::query()->where('slug', 'burger-bakar')->first();

        if ($tenant === null) {
            return;
        }

        $bun = $this->ingredient($tenant, 'Roti burger', 'pcs', 30, 5);
        $patty = $this->ingredient($tenant, 'Daging patty', 'pcs', 30, 5);
        $cheese = $this->ingredient($tenant, 'Keju lembar', 'pcs', 0, 5);
        $egg = $this->ingredient($tenant, 'Telur', 'pcs', 20, 5);
        $potato = $this->ingredient($tenant, 'Kentang', 'gram', 3000, 500);

        $cheeseAddon = Addon::query()->create(['tenant_id' => $tenant->id, 'name' => 'Keju', 'price' => 5000]);
        $cheeseAddon->ingredients()->attach($cheese->id, ['quantity' => 1]);
        $eggAddon = Addon::query()->create(['tenant_id' => $tenant->id, 'name' => 'Telur', 'price' => 4000]);
        $eggAddon->ingredients()->attach($egg->id, ['quantity' => 1]);

        foreach (Product::query()->where('tenant_id', $tenant->id)->get() as $product) {
            if (str_contains($product->name, 'Burger')) {
                $recipe = [$bun->id => ['quantity' => 1], $patty->id => ['quantity' => 1]];

                if (str_contains($product->name, 'Keju')) {
                    $recipe[$cheese->id] = ['quantity' => 1];
                }

                $product->ingredients()->sync($recipe);
                $product->addons()->sync([$cheeseAddon->id, $eggAddon->id]);
                $product->update(['description' => 'Roti panggang, daging sapi, saus khas.']);
            }

            if (str_contains($product->name, 'Kentang')) {
                $product->ingredients()->sync([$potato->id => ['quantity' => 150]]);
            }
        }
    }

    private function ayamGeprek(): void
    {
        $tenant = Tenant::query()->where('slug', 'ayam-geprek-juara')->first();

        if ($tenant === null) {
            return;
        }

        $chicken = $this->ingredient($tenant, 'Ayam potong', 'pcs', 25, 5);
        $rice = $this->ingredient($tenant, 'Nasi', 'gram', 6000, 1000);
        $mozza = $this->ingredient($tenant, 'Keju mozarela', 'gram', 400, 100);

        $sambal = Addon::query()->create(['tenant_id' => $tenant->id, 'name' => 'Ekstra sambal', 'price' => 2000]);

        foreach (Product::query()->where('tenant_id', $tenant->id)->get() as $product) {
            $recipe = [$chicken->id => ['quantity' => 1], $rice->id => ['quantity' => 200]];

            if (str_contains($product->name, 'Keju')) {
                $recipe[$mozza->id] = ['quantity' => 40];
            }

            $product->ingredients()->sync($recipe);
            $product->addons()->sync([$sambal->id]);
        }
    }

    private function bar(): void
    {
        $tenant = Tenant::query()->where('slug', 'bar-gmfs')->first();

        if ($tenant === null) {
            return;
        }

        $tea = $this->ingredient($tenant, 'Teh seduh', 'ml', 5000, 1000);

        Product::query()->where('tenant_id', $tenant->id)->where('name', 'like', '%Teh%')->get()
            ->each(fn (Product $product) => $product->ingredients()->sync([$tea->id => ['quantity' => 250]]));
    }

    private function ingredient(Tenant $tenant, string $name, string $unit, int $stock, int $low): Ingredient
    {
        $ingredient = Ingredient::query()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'unit' => $unit,
            'stock' => $stock,
            'low_stock_threshold' => $low,
        ]);

        if ($stock > 0) {
            InventoryMovement::query()->create([
                'ingredient_id' => $ingredient->id,
                'change' => $stock,
                'stock_after' => $stock,
                'reason' => InventoryMovement::REASON_RESTOCK,
                'note' => 'Stok awal (data contoh)',
            ]);
        }

        return $ingredient;
    }
}
