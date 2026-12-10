<?php

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Checkout;
use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\InventoryService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesKiosk;
use Tests\TestCase;

/**
 * Ingredient stock with recipes and add-ons: the burger + cheese scenario.
 */
class InventoryTest extends TestCase
{
    use CreatesKiosk;
    use RefreshDatabase;

    private Tenant $tenant;

    private Product $burger;

    private Addon $cheese;

    private Ingredient $bun;

    private Ingredient $patty;

    private Ingredient $cheeseStock;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->tenant, , $this->burger] = $this->tenantWithProduct('Burger Bakar', 'burger-bakar', 40000);

        $this->bun = Ingredient::query()->create(['tenant_id' => $this->tenant->id, 'name' => 'Roti burger', 'unit' => 'pcs', 'stock' => 3]);
        $this->patty = Ingredient::query()->create(['tenant_id' => $this->tenant->id, 'name' => 'Daging patty', 'unit' => 'pcs', 'stock' => 5]);
        $this->cheeseStock = Ingredient::query()->create(['tenant_id' => $this->tenant->id, 'name' => 'Keju lembar', 'unit' => 'pcs', 'stock' => 1]);

        $this->burger->ingredients()->attach([$this->bun->id => ['quantity' => 1], $this->patty->id => ['quantity' => 1]]);

        $this->cheese = Addon::query()->create(['tenant_id' => $this->tenant->id, 'name' => 'Keju', 'price' => 5000]);
        $this->cheese->ingredients()->attach($this->cheeseStock->id, ['quantity' => 1]);
        $this->burger->addons()->attach($this->cheese->id);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function checkout(array $items, ?string $key = null, string $method = Checkout::METHOD_CASH): Checkout
    {
        return app(CheckoutService::class)->create($items, $key ?? (string) Str::uuid(), $method, 1)['checkout'];
    }

    public function test_an_order_takes_the_recipe_and_add_on_ingredients_and_writes_the_ledger(): void
    {
        $checkout = $this->checkout([['product_id' => $this->burger->id, 'quantity' => 1, 'addon_ids' => [$this->cheese->id]]]);

        $this->assertSame(2, $this->bun->fresh()->stock);
        $this->assertSame(4, $this->patty->fresh()->stock);
        $this->assertSame(0, $this->cheeseStock->fresh()->stock);
        $this->assertSame(3, InventoryMovement::query()->where('checkout_id', $checkout->id)->where('reason', 'pesanan')->count());

        // The add-on is priced into the line and the gerai total, so the 80:20 split includes it.
        $item = $checkout->items()->with('addons')->first();
        $this->assertSame(5000, $item->addons_amount);
        $this->assertSame(45000, $item->line_total);
        $this->assertSame('Keju', $item->addons->first()->addon_name);
        $this->assertSame(45000, $checkout->tenantOrders()->first()->total_amount);
    }

    public function test_when_the_add_on_runs_out_the_burger_is_still_orderable_without_it(): void
    {
        $this->cheeseStock->update(['stock' => 0]);

        try {
            $this->checkout([['product_id' => $this->burger->id, 'quantity' => 1, 'addon_ids' => [$this->cheese->id]]]);
            $this->fail('An order needing an empty add-on must be refused.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Keju (Burger Bakar Signature Dish)', $exception->errors()['items'][0]);
        }

        $this->assertSame(0, Checkout::query()->count());
        $this->assertSame(3, $this->bun->fresh()->stock);

        $this->checkout([['product_id' => $this->burger->id, 'quantity' => 1]]);
        $this->assertSame(1, Checkout::query()->count());
    }

    public function test_needs_are_summed_across_lines_and_a_short_ingredient_rolls_back_everything(): void
    {
        // Two lines of 2 burgers need 4 buns; only 3 exist. Nothing may be taken.
        try {
            $this->checkout([
                ['product_id' => $this->burger->id, 'quantity' => 2],
                ['product_id' => $this->burger->id, 'quantity' => 2, 'addon_ids' => []],
            ]);
            $this->fail('Four buns from a stock of three must be refused.');
        } catch (ValidationException) {
            // expected
        }

        $this->assertSame(3, $this->bun->fresh()->stock);
        $this->assertSame(5, $this->patty->fresh()->stock);
        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_an_expired_checkout_gives_its_stock_back_exactly_once(): void
    {
        $checkout = $this->checkout([['product_id' => $this->burger->id, 'quantity' => 2]]);
        $this->assertSame(1, $this->bun->fresh()->stock);

        $this->travel((int) config('kiosk.cash_checkout_ttl_minutes') + 1)->minutes();
        $payments = app(PaymentService::class);
        $payments->expireStaleCheckouts();
        $payments->expireStaleCheckouts();
        app(InventoryService::class)->release($checkout->fresh());

        $this->assertSame('expired', $checkout->fresh()->status);
        $this->assertSame(3, $this->bun->fresh()->stock);
        $this->assertSame(2, InventoryMovement::query()->where('checkout_id', $checkout->id)->where('reason', 'batal')->count());
    }

    public function test_a_paid_checkout_keeps_its_stock_taken(): void
    {
        $checkout = $this->checkout([['product_id' => $this->burger->id, 'quantity' => 1]]);
        $cashier = User::query()->create(['name' => 'Kasir', 'email' => 'k@example.test', 'password' => 'password', 'role' => 'cashier']);
        app(PaymentService::class)->confirmCash($checkout, $cashier);

        $this->travel(2)->hours();
        app(PaymentService::class)->expireStaleCheckouts();

        $this->assertSame('paid', $checkout->fresh()->status);
        $this->assertSame(2, $this->bun->fresh()->stock);
    }

    public function test_a_replayed_checkout_does_not_take_stock_twice(): void
    {
        $key = (string) Str::uuid();
        $items = [['product_id' => $this->burger->id, 'quantity' => 1]];

        $this->checkout($items, $key);
        $this->checkout($items, $key);

        $this->assertSame(2, $this->bun->fresh()->stock);
    }

    public function test_an_add_on_the_gerai_does_not_offer_on_that_item_is_refused(): void
    {
        [$other, , $otherProduct] = $this->tenantWithProduct('Gerai Lain', 'gerai-lain', 20000);
        $foreignAddon = Addon::query()->create(['tenant_id' => $other->id, 'name' => 'Sambal', 'price' => 2000]);
        $otherProduct->addons()->attach($foreignAddon->id);

        $this->expectException(ValidationException::class);
        $this->checkout([['product_id' => $this->burger->id, 'quantity' => 1, 'addon_ids' => [$foreignAddon->id]]]);
    }

    public function test_a_menu_item_switched_to_habis_cannot_be_ordered(): void
    {
        $this->burger->update(['is_available' => false]);

        $this->expectException(ValidationException::class);
        $this->checkout([['product_id' => $this->burger->id, 'quantity' => 1]]);
    }

    public function test_portions_follow_the_scarcest_ingredient(): void
    {
        $service = app(InventoryService::class);

        $this->assertSame(3, $service->portions([$this->burger->load('ingredients')])[$this->burger->id]['portions']);
        $this->assertSame(1, $service->portions([$this->cheese->load('ingredients')])[$this->cheese->id]['portions']);

        $this->bun->update(['stock' => 0]);
        $portions = app(InventoryService::class)->portions([$this->burger->fresh()->load('ingredients')]);
        $this->assertSame(0, $portions[$this->burger->id]['portions']);
        $this->assertSame(['Roti burger'], $portions[$this->burger->id]['short']);
    }

    public function test_restock_and_correction_are_logged_with_the_user(): void
    {
        $user = User::query()->create(['tenant_id' => $this->tenant->id, 'name' => 'Gerai', 'email' => 'g@example.test', 'password' => 'password', 'role' => 'tenant_manager']);
        $service = app(InventoryService::class);

        $service->adjust($this->bun, InventoryMovement::REASON_RESTOCK, 10, $user, 'Belanja pagi');
        $this->assertSame(13, $this->bun->fresh()->stock);

        $service->adjust($this->bun, InventoryMovement::REASON_CORRECTION, 8, $user, 'Hitung ulang');
        $this->assertSame(8, $this->bun->fresh()->stock);

        $this->assertSame([10, -5], InventoryMovement::query()->where('ingredient_id', $this->bun->id)->orderBy('id')->pluck('change')->all());
    }
}
