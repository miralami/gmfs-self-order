<?php

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Checkout;
use App\Models\Ingredient;
use App\Models\TenantOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesKiosk;
use Tests\TestCase;

/**
 * The four Tabel III-4 scenarios through the Blade pages: pelanggan orders
 * from two gerai and pays cash, kasir confirms, gerai queues, pengelola reads.
 */
class WebPrototypeTest extends TestCase
{
    use CreatesKiosk;
    use RefreshDatabase;

    private function staff(string $role, ?int $tenantId = null): User
    {
        return User::query()->create([
            'tenant_id' => $tenantId,
            'name' => ucfirst($role),
            'email' => $role.'-'.Str::random(5).'@example.test',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    /**
     * @return array{0: Checkout, 1: array<int, mixed>}
     */
    private function customerPlacesCashOrderFromTwoGerai(): array
    {
        [$first, , $food] = $this->tenantWithProduct('Gerai Satu', 'gerai-satu', 30000);
        [$second, , $drink] = $this->tenantWithProduct('Gerai Dua', 'gerai-dua', 15000);

        $this->get('/meja/5')->assertRedirect(route('menu'));
        $this->get(route('menu'))->assertOk()->assertSee('Gerai Satu')->assertSee('Meja 5');

        $this->post(route('keranjang.tambah'), ['product_id' => $food->id]);
        $this->post(route('keranjang.tambah'), ['product_id' => $food->id]);
        $this->post(route('keranjang.tambah'), ['product_id' => $drink->id]);

        $this->get(route('pesanan.baru'))->assertOk()->assertSee('2 gerai')->assertSee('Rp 75.000');
        $token = session('token_pesanan');

        $this->post(route('pesanan.buat'), ['metode' => 'cash', 'token' => $token])->assertRedirect();

        return [Checkout::query()->sole(), [$first, $second, $token]];
    }

    public function test_a_table_qr_outside_the_configured_tables_is_not_found(): void
    {
        $this->get('/meja/0')->assertNotFound();
        $this->get('/meja/'.((int) config('kiosk.table_count') + 1))->assertNotFound();
    }

    public function test_the_menu_asks_for_a_table_first(): void
    {
        $this->get(route('menu'))->assertRedirect(route('beranda'));
    }

    public function test_pelanggan_orders_from_two_gerai_and_gets_a_cash_code_with_the_table_number(): void
    {
        [$checkout, [, , $token]] = $this->customerPlacesCashOrderFromTwoGerai();

        $this->assertSame(Checkout::METHOD_CASH, $checkout->payment_method);
        $this->assertSame(5, $checkout->table_number);
        $this->assertSame(75000, $checkout->total_amount);
        $this->assertSame(2, $checkout->tenantOrders()->count());

        $this->get(route('pesanan.show', $checkout->reference))
            ->assertOk()
            ->assertSee($checkout->order_code)
            ->assertSee('Tunjukkan kode ini ke kasir');

        // A double submit of the same review screen does not create a second order.
        // Cart shape since the add-on work: line key => {product_id, addon_ids, quantity}.
        $this->withSession(['meja' => 5, 'keranjang' => ['1' => ['product_id' => 1, 'addon_ids' => [], 'quantity' => 1]]])
            ->post(route('pesanan.buat'), ['metode' => 'cash', 'token' => $token]);
        $this->assertSame(1, Checkout::query()->count());
    }

    public function test_kasir_confirms_once_then_the_gerai_sees_and_queues_only_its_own_order(): void
    {
        [$checkout, [$first, $second]] = $this->customerPlacesCashOrderFromTwoGerai();
        $kasir = $this->staff('cashier');

        $this->actingAs($kasir)->get(route('kasir.index'))->assertOk()->assertSee($checkout->order_code);
        $this->actingAs($kasir)->post(route('kasir.konfirmasi', $checkout->reference))
            ->assertSessionHas('status');
        $this->actingAs($kasir)->post(route('kasir.konfirmasi', $checkout->reference))
            ->assertSessionHas('warning');

        $this->assertSame('paid', $checkout->fresh()->status);

        $firstOrder = $checkout->tenantOrders()->where('tenant_id', $first->id)->first();
        $secondOrder = $checkout->tenantOrders()->where('tenant_id', $second->id)->first();
        $geraiSatu = $this->staff('tenant_manager', $first->id);

        $this->actingAs($geraiSatu)->get(route('gerai.index'))
            ->assertOk()
            ->assertSee($firstOrder->public_code)
            ->assertDontSee($secondOrder->public_code)
            ->assertSee('Gerai Satu Signature Dish');

        $this->actingAs($geraiSatu)->post(route('gerai.proses', $secondOrder))->assertForbidden();
        $this->assertSame(TenantOrder::STATUS_PAID, $secondOrder->fresh()->status);

        $this->actingAs($geraiSatu)->post(route('gerai.proses', $firstOrder))->assertSessionHas('status');
        $this->assertSame(TenantOrder::STATUS_QUEUED, $firstOrder->fresh()->status);
    }

    public function test_gerai_cannot_queue_an_unpaid_order(): void
    {
        [$checkout, [$first]] = $this->customerPlacesCashOrderFromTwoGerai();
        $order = $checkout->tenantOrders()->where('tenant_id', $first->id)->first();

        $this->actingAs($this->staff('tenant_manager', $first->id))
            ->post(route('gerai.proses', $order))
            ->assertSessionHas('warning');

        $this->assertSame(TenantOrder::STATUS_UNPAID, $order->fresh()->status);
    }

    public function test_pengelola_reads_the_period_recap_and_gerai_revenue_is_its_own(): void
    {
        [$checkout, [$first]] = $this->customerPlacesCashOrderFromTwoGerai();
        $this->actingAs($this->staff('cashier'))->post(route('kasir.konfirmasi', $checkout->reference));

        $this->actingAs($this->staff('operator'))->get(route('pengelola.bagi-hasil'))
            ->assertOk()
            ->assertSee('Gerai Satu')
            ->assertSee('Gerai Dua')
            ->assertSee('Rp 75.000')
            ->assertSee('Rp 15.000');

        // Gerai Satu sold 60.000: share 48.000, fee 12.000. Gerai Dua's 15.000 is not counted.
        $this->actingAs($this->staff('tenant_manager', $first->id))->get(route('gerai.index'))
            ->assertSee('Rp 60.000')
            ->assertSee('Rp 48.000')
            ->assertSee('Rp 12.000');
    }

    public function test_staff_pages_need_login_and_the_right_role(): void
    {
        $this->get(route('kasir.index'))->assertRedirect(route('masuk'));

        $this->actingAs($this->staff('cashier'))->get(route('pengelola.index'))->assertForbidden();
        $this->actingAs($this->staff('operator'))->get(route('kasir.index'))->assertForbidden();
        $this->actingAs($this->staff('operator'))->get(route('gerai.index'))->assertForbidden();
    }

    public function test_staff_log_in_with_a_password_and_land_on_their_page(): void
    {
        $kasir = $this->staff('cashier');

        $this->post(route('masuk'), ['email' => $kasir->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->post(route('masuk'), ['email' => $kasir->email, 'password' => 'password'])
            ->assertRedirect(route('kasir.index'));
    }

    public function test_a_cart_left_idle_on_a_shared_tablet_is_emptied(): void
    {
        [, , $product] = $this->tenantWithProduct();

        $this->get('/meja/2');
        $this->post(route('keranjang.tambah'), ['product_id' => $product->id]);
        $this->assertNotEmpty(session('keranjang'));

        $this->travel((int) config('kiosk.cart_idle_minutes') + 1)->minutes();

        $this->get(route('menu'))->assertOk()->assertSee('Keranjang dikosongkan');
        $this->assertEmpty(session('keranjang', []));
    }

    public function test_pelanggan_picks_an_add_on_and_an_empty_add_on_cannot_be_ticked(): void
    {
        [$tenant, , $burger] = $this->tenantWithProduct('Burger Bakar', 'burger-bakar', 40000);
        $cheeseStock = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Keju lembar', 'unit' => 'pcs', 'stock' => 0]);
        $egg = Addon::query()->create(['tenant_id' => $tenant->id, 'name' => 'Telur', 'price' => 4000]);
        $cheese = Addon::query()->create(['tenant_id' => $tenant->id, 'name' => 'Keju', 'price' => 5000]);
        $cheese->ingredients()->attach($cheeseStock->id, ['quantity' => 1]);
        $burger->addons()->attach([$egg->id, $cheese->id]);

        $this->get('/meja/3');
        $this->get(route('menu'))->assertSee('Bisa pilih tambahan');
        $this->get(route('menu.produk', $burger))
            ->assertOk()
            ->assertSee('Telur')
            ->assertSee('Keju')
            ->assertSee('Habis');

        $this->post(route('keranjang.tambah'), ['product_id' => $burger->id, 'addon_ids' => [$egg->id], 'quantity' => 2]);
        $this->get(route('pesanan.baru'))->assertOk()->assertSee('+ Telur')->assertSee('Rp 88.000');

        // Forcing the empty add-on in shows the reason and blocks payment; the cart is kept.
        $this->post(route('keranjang.tambah'), ['product_id' => $burger->id, 'addon_ids' => [$cheese->id]]);
        $this->get(route('menu'))->assertSee('Stok tidak cukup untuk: Keju');
        $this->get(route('pesanan.baru'))->assertRedirect();
        $this->assertCount(2, session('keranjang'));
    }
}
