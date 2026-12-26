<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Checkout;
use App\Models\Ingredient;
use App\Models\PaymentAttempt;
use App\Models\Product;
use App\Models\TenantOrder;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesKiosk;
use Tests\TestCase;

/**
 * Problems found in the blind UI test of 26 Dec 2026 (docs/UJI-BUTA-UI.md).
 */
class BlindTestFixesTest extends TestCase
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
     * @param  array<int, Product>  $products
     */
    private function order(array $products, string $method = Checkout::METHOD_CASH, int $table = 7): Checkout
    {
        return app(CheckoutService::class)->create(
            array_map(fn (Product $product): array => ['product_id' => $product->id, 'quantity' => 1], $products),
            (string) Str::uuid(),
            $method,
            $table,
        )['checkout'];
    }

    // --- Pelanggan: perangkat bersama ---

    public function test_another_table_starts_with_an_empty_cart(): void
    {
        [, , $product] = $this->tenantWithProduct();

        $this->get('/meja/12');
        $this->post(route('keranjang.tambah'), ['product_id' => $product->id]);
        $this->get('/meja/12');
        $this->assertCount(1, session('keranjang'));

        // Another table with something in the cart: ask, because it is either the same
        // guest who moved or the next guest on a shared screen. Nothing is lost silently.
        $this->get('/meja/3')->assertOk()->assertSee('Pindah ke meja 3')->assertDontSee($product->name);
        $this->assertSame(12, session('meja'));

        $this->post(route('meja.pilih'), ['meja' => 3, 'pindai' => 1]);
        $this->assertSame(3, session('meja'));
        $this->assertEmpty(session('keranjang', []));
        $this->assertNull(session('perangkat_bersama'));
    }

    public function test_a_guest_who_moves_to_another_table_can_take_the_cart_along(): void
    {
        [, , $product] = $this->tenantWithProduct();

        $this->get('/meja/12');
        $this->post(route('keranjang.tambah'), ['product_id' => $product->id]);
        $this->post(route('meja.pilih'), ['meja' => 3, 'ganti' => 1]);

        $this->assertSame(3, session('meja'));
        $this->assertCount(1, session('keranjang'));
    }

    public function test_the_tablet_start_page_begins_a_new_order_but_changing_the_table_keeps_the_cart(): void
    {
        [, , $product] = $this->tenantWithProduct();

        $this->post(route('meja.pilih'), ['meja' => 4]);
        $this->post(route('keranjang.tambah'), ['product_id' => $product->id]);
        $this->get(route('beranda', ['ganti' => 1]))->assertSee('Ganti nomor meja')->assertSee('value="4"', false);
        $this->post(route('meja.pilih'), ['meja' => 5, 'ganti' => 1]);
        $this->assertSame(5, session('meja'));
        $this->assertCount(1, session('keranjang'));

        $this->get(route('beranda'))->assertDontSee('value="5"', false);
        $this->post(route('meja.pilih'), ['meja' => 5]);
        $this->assertEmpty(session('keranjang', []));
    }

    public function test_a_shared_device_is_cleared_for_the_next_customer(): void
    {
        [, , $product] = $this->tenantWithProduct();

        $this->post(route('meja.pilih'), ['meja' => 4]);
        $this->post(route('keranjang.tambah'), ['product_id' => $product->id]);
        $this->get(route('pesanan.baru'));
        $this->post(route('pesanan.buat'), ['metode' => 'cash', 'token' => session('token_pesanan')]);
        $checkout = Checkout::query()->sole();

        $this->get(route('pesanan.show', $checkout->reference))->assertSee('pelanggan berikutnya')->assertSee('data-idle', false);
        $this->post(route('selesai'))->assertRedirect(route('beranda'));
        $this->get(route('beranda'))->assertDontSee($checkout->order_code);
        $this->get(route('menu'))->assertRedirect(route('beranda'));

        // A phone that scanned the QR code is not a shared device.
        $this->get('/meja/4');
        $this->get(route('pesanan.show', $checkout->reference))->assertDontSee('pelanggan berikutnya')->assertDontSee('data-idle', false);
    }

    public function test_going_back_after_ordering_leads_to_the_order_not_to_an_empty_menu(): void
    {
        [, , $product] = $this->tenantWithProduct();

        $this->get('/meja/4');
        $this->post(route('keranjang.tambah'), ['product_id' => $product->id]);
        $this->get(route('pesanan.baru'));
        $this->post(route('pesanan.buat'), ['metode' => 'cash', 'token' => session('token_pesanan')]);
        $checkout = Checkout::query()->sole();

        $this->get(route('pesanan.baru'))->assertRedirect(route('pesanan.show', $checkout->reference));
    }

    // --- Pelanggan: menu dan stok ---

    public function test_the_menu_can_be_searched_by_dish_or_gerai(): void
    {
        $this->tenantWithProduct('Bakso Pak Min', 'bakso', 20000);
        $this->tenantWithProduct('Sate Khas', 'sate', 30000);
        $this->get('/meja/4');

        $this->get(route('menu', ['cari' => 'bakso']))->assertOk()->assertSee('Bakso Pak Min Signature Dish')->assertDontSee('Sate Khas Signature Dish');
        $this->get(route('menu', ['cari' => 'zzz']))->assertOk()->assertSee('Tidak ada menu');
    }

    public function test_adding_more_than_the_stock_allows_stops_at_the_stock_and_says_so(): void
    {
        [$tenant, , $product] = $this->tenantWithProduct('Kebab', 'kebab', 30000);
        $meat = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Daging', 'unit' => 'pcs', 'stock' => 3]);
        $product->ingredients()->attach($meat->id, ['quantity' => 1]);
        $this->get('/meja/4');

        $this->post(route('keranjang.tambah'), ['product_id' => $product->id, 'quantity' => 50])->assertSessionHas('warning');
        $key = array_key_first(session('keranjang'));
        $this->assertSame(3, session('keranjang')[$key]['quantity']);

        $this->post(route('keranjang.ubah'), ['line' => (string) $key, 'quantity' => 9])->assertSessionHas('warning');
        $this->assertSame(3, session('keranjang')[$key]['quantity']);

        // At the limit the + button is off, so nobody has to run into the message.
        $this->get(route('menu'))->assertSee('aria-label="Tambah Kebab Signature Dish" disabled', false);

        // Someone else takes the stock: the line keeps its real price and offers the number left.
        $meat->update(['stock' => 1]);
        $this->get(route('menu'))->assertSee('Tersisa 1 porsi')->assertSee('Jadikan 1')->assertSee('Rp 90.000');
    }

    // --- Pelanggan: QRIS gagal ---

    public function test_a_failed_qris_shows_no_technical_text_and_offers_cash_for_the_same_order(): void
    {
        config(['services.midtrans.server_key' => '']);
        [, , $product] = $this->tenantWithProduct();
        $checkout = $this->order([$product], Checkout::METHOD_QRIS);

        $this->get(route('pesanan.show', $checkout->reference))
            ->assertSee('Bayar tunai di kasir')
            ->assertDontSee('artisan')
            ->assertDontSee('.env')
            ->assertDontSee('Saya sudah bayar');

        $this->post(route('pesanan.tunai', $checkout->reference))->assertRedirect(route('pesanan.show', $checkout->reference));
        $this->get(route('pesanan.show', $checkout->reference))->assertSee('Tunjukkan kode ini ke kasir');

        $this->assertSame('paid', app(PaymentService::class)->confirmCash($checkout->fresh(), $this->staff('cashier')));
        $this->assertSame(1, Checkout::query()->count());
    }

    public function test_an_order_with_a_live_qr_cannot_become_cash(): void
    {
        config(['services.midtrans.server_key' => 'SB-test']);
        $this->fakeSuccessfulCharge();
        [, , $product] = $this->tenantWithProduct();
        $checkout = $this->order([$product], Checkout::METHOD_QRIS);
        $service = app(PaymentService::class);
        $service->startAttempt($checkout);

        // Otherwise one order could be paid twice: at the cashier and with the QR still open.
        $this->assertSame('qr_open', $service->switchToCash($checkout));
        $this->assertSame(Checkout::METHOD_QRIS, $checkout->fresh()->payment_method);
        $this->assertSame(0, $checkout->paymentAttempts()->where('gateway', PaymentAttempt::GATEWAY_CASH)->count());
    }

    public function test_switching_to_cash_is_refused_for_closed_orders_and_happens_once(): void
    {
        [, , $product] = $this->tenantWithProduct();
        $service = app(PaymentService::class);

        $late = $this->order([$product], Checkout::METHOD_QRIS);
        $this->travel(16)->minutes();
        $this->assertSame('closed', $service->switchToCash($late));

        $checkout = $this->order([$product], Checkout::METHOD_QRIS);
        $this->assertSame('switched', $service->switchToCash($checkout));
        $this->assertSame('already_cash', $service->switchToCash($checkout));
        $this->assertSame(1, $checkout->paymentAttempts()->where('gateway', PaymentAttempt::GATEWAY_CASH)->count());
        $this->assertTrue($checkout->fresh()->expires_at->gt(now()->addMinutes(25)));

        $service->confirmCash($checkout->fresh(), $this->staff('cashier'));
        $this->assertSame('closed', $service->switchToCash($checkout));
    }

    public function test_an_unpaid_status_check_is_not_shown_as_a_success(): void
    {
        [, , $product] = $this->tenantWithProduct();
        $checkout = $this->order([$product], Checkout::METHOD_QRIS);

        $this->post(route('pesanan.cek-status', $checkout->reference))->assertSessionHas('warning')->assertSessionMissing('status');
    }

    // --- Kasir ---

    public function test_a_table_number_at_the_cashier_matches_that_table_only(): void
    {
        [, , $product] = $this->tenantWithProduct();
        $right = $this->order([$product], table: 9);
        $wrong = $this->order([$product], table: 23);
        $wrong->update(['order_code' => 'GMFS-3A5GB9']);
        $kasir = $this->staff('cashier');

        foreach (['9', 'meja 9', 'Meja9'] as $search) {
            $this->actingAs($kasir)->get(route('kasir.index', ['cari' => $search]))->assertSee($right->order_code)->assertDontSee('GMFS-3A5GB9');
        }
        $this->actingAs($kasir)->get(route('kasir.index', ['cari' => '3a5gb9']))->assertSee('GMFS-3A5GB9')->assertDontSee($right->order_code);
    }

    public function test_the_cashier_search_explains_an_order_that_is_no_longer_waiting(): void
    {
        [, , $product] = $this->tenantWithProduct();
        $kasir = $this->staff('cashier');
        $paid = $this->order([$product]);
        app(PaymentService::class)->confirmCash($paid, $kasir);
        $late = $this->order([$product]);
        $this->travel(31)->minutes();

        $this->actingAs($kasir)->get(route('kasir.index', ['cari' => $paid->order_code]))->assertSee('sudah lunas');
        $this->actingAs($kasir)->get(route('kasir.index', ['cari' => $late->order_code]))->assertSee('sudah lewat batas waktu');
    }

    // --- Gerai ---

    public function test_the_gerai_sees_the_code_the_customer_holds_and_only_todays_queue(): void
    {
        [$tenant, , $product] = $this->tenantWithProduct();
        $user = $this->staff('tenant_manager', $tenant->id);
        $checkout = $this->order([$product]);
        app(PaymentService::class)->confirmCash($checkout, $this->staff('cashier'));
        $order = $checkout->tenantOrders()->sole();

        $this->actingAs($user)->get(route('gerai.index'))->assertSee($checkout->order_code)->assertSee($order->public_code);

        $order->update(['status' => TenantOrder::STATUS_QUEUED, 'queued_at' => now()->subDays(3)]);
        $this->actingAs($user)->get(route('gerai.index'))->assertSee('Belum ada pesanan yang disiapkan hari ini')->assertSee('Hari sebelumnya');
    }

    public function test_a_menu_price_must_be_more_than_zero_and_the_name_has_a_limit(): void
    {
        [$tenant] = $this->tenantWithProduct();
        $user = $this->staff('tenant_manager', $tenant->id);

        $this->actingAs($user)->post(route('gerai.menu.store'), ['name' => 'Gratis', 'price' => 0])->assertSessionHasErrors(['price' => 'Harga harus lebih dari Rp 0.']);
        $this->actingAs($user)->post(route('gerai.menu.store'), ['name' => str_repeat('a', 81), 'price' => 1000])->assertSessionHasErrors('name');
    }

    public function test_staff_pages_are_not_kept_by_the_browser_after_logging_out(): void
    {
        $this->assertStringContainsString('no-store', (string) $this->actingAs($this->staff('cashier'))->get(route('kasir.index'))->headers->get('Cache-Control'));
    }

    public function test_a_recipe_line_without_an_amount_is_refused_instead_of_dropped(): void
    {
        [$tenant] = $this->tenantWithProduct();
        $meat = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Daging', 'unit' => 'pcs', 'stock' => 3]);
        $user = $this->staff('tenant_manager', $tenant->id);

        $this->actingAs($user)->post(route('gerai.menu.store'), ['name' => 'Kebab', 'price' => 1000, 'recipe' => [['ingredient_id' => $meat->id, 'quantity' => '']]])
            ->assertSessionHasErrors('recipe.0.quantity');
        $this->actingAs($user)->post(route('gerai.menu.store'), ['name' => 'Kebab', 'price' => 1000, 'recipe' => [['ingredient_id' => '', 'quantity' => ''], ['ingredient_id' => $meat->id, 'quantity' => 2]]])
            ->assertSessionHas('status');
    }

    public function test_logging_in_never_lands_on_a_page_of_the_previous_role(): void
    {
        [$tenant] = $this->tenantWithProduct();
        $gerai = $this->staff('tenant_manager', $tenant->id);

        $this->get(route('kasir.index'))->assertRedirect(route('masuk'));
        $this->post(route('masuk'), ['email' => $gerai->email, 'password' => 'password'])->assertRedirect(route('gerai.index'));
        $this->post(route('keluar'));

        // A page of the own role is still remembered.
        $this->get(route('gerai.menu.index'))->assertRedirect(route('masuk'));
        $this->post(route('masuk'), ['email' => $gerai->email, 'password' => 'password'])->assertRedirect(route('gerai.menu.index'));
    }

    // --- Pengelola ---

    public function test_the_statement_of_one_gerai_adds_up_to_its_recap_row(): void
    {
        [$first, , $food] = $this->tenantWithProduct('Gerai Satu', 'satu', 33333);
        [$second, , $drink] = $this->tenantWithProduct('Gerai Dua', 'dua', 15000);
        $kasir = $this->staff('cashier');
        foreach ([[$food, $drink], [$food]] as $products) {
            app(PaymentService::class)->confirmCash($this->order($products), $kasir);
        }
        $this->order([$food]); // unpaid, never counted

        // 2 x 33.333 = 66.666; fee per order floor(6666,6) = 6.666, so 13.332 and 53.334.
        $operator = $this->staff('operator');
        $page = $this->actingAs($operator)->get(route('pengelola.bagi-hasil.gerai', $first))->assertOk();
        $page->assertSee('Rp 66.666')->assertSee('Rp 53.334')->assertSee('Rp 13.332')->assertDontSee('Gerai Dua Signature Dish')->assertDontSee('Rp 48.333');
        $this->actingAs($operator)->get(route('pengelola.bagi-hasil'))->assertSee('Rp 53.334')->assertSee(route('pengelola.bagi-hasil.gerai', $first), false);

        $csv = $this->actingAs($operator)->get(route('pengelola.bagi-hasil.gerai.ekspor', $first))->assertOk()->streamedContent();
        $this->assertStringContainsString('66666;53334;13332', $csv);

        // The gerai reads the same statement about itself, and only itself.
        $this->actingAs($this->staff('tenant_manager', $first->id))->get(route('gerai.pendapatan'))->assertOk()->assertSee('Rp 53.334')->assertDontSee('Gerai Dua');
        $this->actingAs($this->staff('tenant_manager', $second->id))->get(route('gerai.pendapatan'))->assertOk()->assertDontSee('Rp 53.334');
        $this->actingAs($this->staff('tenant_manager', $second->id))->get(route('pengelola.bagi-hasil.gerai', $first))->assertForbidden();
    }

    public function test_corrected_dates_are_explained(): void
    {
        $operator = $this->staff('operator');

        $this->actingAs($operator)->get(route('pengelola.bagi-hasil', ['dari' => '2026-12-20', 'sampai' => '2026-12-10']))->assertSee('Tanggalnya terbalik');
        $this->actingAs($operator)->get(route('pengelola.bagi-hasil', ['dari' => '', 'sampai' => '']))->assertSee('Tanggal belum lengkap');
        $this->actingAs($operator)->get(route('pengelola.bagi-hasil', ['dari' => '2026-02-31', 'sampai' => '2026-03-05']))->assertSee('Tanggal belum lengkap');
        $this->actingAs($operator)->get(route('pengelola.bagi-hasil'))->assertDontSee('Tanggalnya terbalik')->assertDontSee('Tanggal belum lengkap');
    }

    public function test_the_pengelola_finds_an_old_order_by_code_and_a_table_by_name(): void
    {
        [, , $product] = $this->tenantWithProduct();
        $operator = $this->staff('operator');
        $old = $this->order([$product], table: 25);
        $this->travel(40)->days();
        $new = $this->order([$product], table: 25);

        $this->actingAs($operator)->get(route('pengelola.pesanan', ['cari' => $old->order_code]))->assertSee($old->order_code.'</a></td>', false);
        $this->actingAs($operator)->get(route('pengelola.pesanan', ['cari' => $old->tenantOrders()->value('public_code')]))->assertSee($old->order_code);
        $this->actingAs($operator)->get(route('pengelola.pesanan', ['cari' => 'meja 25']))->assertSee($new->order_code)->assertDontSee($old->order_code);
    }

    public function test_one_order_shows_every_amount_and_who_took_the_cash(): void
    {
        [$first, , $food] = $this->tenantWithProduct('Gerai Satu', 'satu', 30000);
        [, , $drink] = $this->tenantWithProduct('Gerai Dua', 'dua', 15000);
        $checkout = $this->order([$food, $drink]);
        $kasir = $this->staff('cashier');
        app(PaymentService::class)->confirmCash($checkout, $kasir);

        $this->actingAs($this->staff('operator'))->get(route('pengelola.pesanan.rincian', $checkout))->assertOk()
            ->assertSee($checkout->order_code)->assertSee($kasir->name)
            ->assertSee('Rp 24.000')->assertSee('Rp 6.000')->assertSee('Rp 12.000')->assertSee('Rp 45.000');
        $this->actingAs($this->staff('tenant_manager', $first->id))->get(route('pengelola.pesanan.rincian', $checkout))->assertForbidden();
    }

    public function test_a_period_that_is_still_running_says_so(): void
    {
        $operator = $this->staff('operator');
        $last = Period::presets()['Minggu lalu'];

        $this->actingAs($operator)->get(route('pengelola.bagi-hasil'))->assertSee('Periode ini belum selesai');
        $this->actingAs($operator)->get(route('pengelola.bagi-hasil', $last))->assertDontSee('Periode ini belum selesai');
    }

    public function test_a_category_in_use_is_only_deleted_after_its_menus_get_another(): void
    {
        [, , $product] = $this->tenantWithProduct();
        $food = Category::query()->create(['name' => 'Makanan', 'sort_order' => 1]);
        $snack = Category::query()->create(['name' => 'Camilan', 'sort_order' => 2]);
        $product->update(['category_id' => $food->id]);
        $operator = $this->staff('operator');

        $this->actingAs($operator)->delete(route('pengelola.kategori.destroy', $food))->assertSessionHasErrors('pengganti');
        $this->actingAs($operator)->delete(route('pengelola.kategori.destroy', $food), ['pengganti' => $food->id])->assertSessionHasErrors('pengganti');
        $this->assertSame($food->id, $product->fresh()->category_id);

        $this->actingAs($operator)->delete(route('pengelola.kategori.destroy', $food), ['pengganti' => $snack->id])->assertSessionHas('status');
        $this->assertSame($snack->id, $product->fresh()->category_id);
        $this->assertNull($food->fresh());
    }

    public function test_a_password_that_is_too_short_reports_it_at_that_account(): void
    {
        [$tenant] = $this->tenantWithProduct();
        $account = $this->staff('tenant_manager', $tenant->id);

        $page = $this->actingAs($this->staff('operator'))->from(route('pengelola.gerai.index'))->followingRedirects()
            ->post(route('pengelola.akun.sandi', $account), ['password' => 'abc'])
            ->assertSee('Kata sandi minimal 8 karakter. Sandi lama masih berlaku.');
        $this->assertMatchesRegularExpression('/id="gerai-'.$tenant->id.'"\s+open/', (string) $page->getContent());
    }

    public function test_a_category_with_the_same_name_in_other_letters_is_refused(): void
    {
        $operator = $this->staff('operator');
        $this->actingAs($operator)->post(route('pengelola.kategori.store'), ['name' => 'Makanan']);
        $this->actingAs($operator)->post(route('pengelola.kategori.store'), ['name' => 'makanan '])->assertSessionHasErrors('name');
        $this->actingAs($operator)->post(route('pengelola.kategori.store'), ['name' => 'Minuman']);

        // Without a number a new category goes last.
        $this->assertSame([1, 2], Category::query()->orderBy('id')->pluck('sort_order')->all());
    }
}
