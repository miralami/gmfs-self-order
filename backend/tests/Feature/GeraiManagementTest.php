<?php

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesKiosk;
use Tests\TestCase;

/**
 * Gerai manages its own menu, add-ons and ingredients; nobody else may.
 */
class GeraiManagementTest extends TestCase
{
    use CreatesKiosk;
    use RefreshDatabase;

    private function geraiUser(Tenant $tenant): User
    {
        return User::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Penjaga '.$tenant->name,
            'email' => Str::random(6).'@example.test',
            'password' => 'password',
            'role' => 'tenant_manager',
        ]);
    }

    public function test_gerai_builds_a_menu_item_with_recipe_and_add_on(): void
    {
        [$tenant] = $this->tenantWithProduct('Burger Bakar', 'burger-bakar', 40000);
        $user = $this->geraiUser($tenant);

        $this->actingAs($user)->post(route('gerai.bahan.store'), ['name' => 'Roti burger', 'unit' => 'pcs', 'stock' => 20, 'low_stock_threshold' => 5])
            ->assertSessionHas('status');
        $bun = Ingredient::query()->where('name', 'Roti burger')->sole();
        $this->assertSame(20, $bun->stock);
        $this->assertSame('Stok awal', InventoryMovement::query()->where('ingredient_id', $bun->id)->value('note'));

        $this->actingAs($user)->post(route('gerai.addon.store'), ['name' => 'Telur', 'price' => 4000])->assertSessionHas('status');
        $egg = Addon::query()->where('name', 'Telur')->sole();

        $this->actingAs($user)->post(route('gerai.menu.store'), [
            'name' => 'Burger Telur',
            'price' => 38000,
            'recipe' => [['ingredient_id' => $bun->id, 'quantity' => 1], ['ingredient_id' => '', 'quantity' => '']],
            'addon_ids' => [$egg->id],
        ])->assertRedirect(route('gerai.menu.index'));

        $burger = Product::query()->where('name', 'Burger Telur')->sole();
        $this->assertSame($tenant->id, $burger->tenant_id);
        $this->assertSame([$bun->id], $burger->ingredients->pluck('id')->all());
        $this->assertSame([$egg->id], $burger->addons->pluck('id')->all());

        $this->actingAs($user)->get(route('gerai.menu.index'))->assertOk()->assertSee('Burger Telur')->assertSee('Sisa 20 porsi');
    }

    public function test_a_gerai_cannot_touch_another_gerais_menu_add_on_or_stock(): void
    {
        [$mine] = $this->tenantWithProduct('Gerai Saya', 'gerai-saya');
        [$other, , $theirProduct] = $this->tenantWithProduct('Gerai Lain', 'gerai-lain');
        $theirAddon = Addon::query()->create(['tenant_id' => $other->id, 'name' => 'Sambal', 'price' => 2000]);
        $theirStock = Ingredient::query()->create(['tenant_id' => $other->id, 'name' => 'Cabai', 'unit' => 'gram', 'stock' => 100]);
        $user = $this->geraiUser($mine);

        $this->actingAs($user)->get(route('gerai.menu.edit', $theirProduct))->assertForbidden();
        $this->actingAs($user)->put(route('gerai.menu.update', $theirProduct), ['name' => 'Diretas', 'price' => 1])->assertForbidden();
        $this->actingAs($user)->post(route('gerai.menu.ketersediaan', $theirProduct))->assertForbidden();
        $this->actingAs($user)->post(route('gerai.addon.arsip', $theirAddon))->assertForbidden();
        $this->actingAs($user)->post(route('gerai.bahan.stok', $theirStock), ['reason' => 'koreksi', 'amount' => 0])->assertForbidden();

        $this->assertSame(100, $theirStock->fresh()->stock);
        $this->assertNotSame('Diretas', $theirProduct->fresh()->name);
        $this->actingAs($user)->get(route('gerai.menu.index'))->assertDontSee($theirProduct->name);
    }

    public function test_a_recipe_cannot_use_another_gerais_ingredient(): void
    {
        [$mine] = $this->tenantWithProduct('Gerai Saya', 'gerai-saya');
        [$other] = $this->tenantWithProduct('Gerai Lain', 'gerai-lain');
        $theirStock = Ingredient::query()->create(['tenant_id' => $other->id, 'name' => 'Cabai', 'unit' => 'gram', 'stock' => 100]);

        $this->actingAs($this->geraiUser($mine))->post(route('gerai.menu.store'), [
            'name' => 'Nasi Pedas',
            'price' => 20000,
            'recipe' => [['ingredient_id' => $theirStock->id, 'quantity' => 10]],
        ])->assertSessionHasErrors('recipe.0.ingredient_id');

        $this->assertFalse(Product::query()->where('name', 'Nasi Pedas')->exists());
    }

    public function test_switching_an_item_to_habis_and_archiving_hide_it_from_customers(): void
    {
        [$tenant, , $product] = $this->tenantWithProduct('Gerai Satu', 'gerai-satu');
        $user = $this->geraiUser($tenant);

        $this->actingAs($user)->post(route('gerai.menu.ketersediaan', $product));
        $this->assertFalse($product->fresh()->is_available);

        $this->actingAs($user)->post(route('gerai.menu.arsip', $product));
        $this->assertFalse($product->fresh()->is_active);
        $this->assertTrue(Product::query()->whereKey($product->id)->exists(), 'Archiving never deletes.');
    }

    public function test_pengelola_and_kasir_cannot_edit_menus(): void
    {
        [, , $product] = $this->tenantWithProduct();

        foreach (['operator', 'cashier'] as $role) {
            $user = User::query()->create(['name' => $role, 'email' => $role.'@example.test', 'password' => 'password', 'role' => $role]);
            $this->actingAs($user)->get(route('gerai.menu.index'))->assertForbidden();
            $this->actingAs($user)->post(route('gerai.menu.ketersediaan', $product))->assertForbidden();
        }
    }
}
