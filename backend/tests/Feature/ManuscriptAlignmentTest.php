<?php

namespace Tests\Feature;

use App\Models\Checkout;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use App\Support\GeraiCount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesKiosk;
use Tests\TestCase;

/**
 * Details the proposal manuscript states about GMFS: 13 gerai plus a bar that is
 * not a gerai (Batasan 1), a recap per period that needs no copying (I.1, I.5),
 * and a payment status the customer can find without a paper receipt (I.1).
 */
class ManuscriptAlignmentTest extends TestCase
{
    use CreatesKiosk;
    use RefreshDatabase;

    private function staff(string $role): User
    {
        return User::query()->firstOrCreate(
            ['email' => $role.'@example.test'],
            ['name' => ucfirst($role), 'password' => 'password', 'role' => $role],
        );
    }

    private function cashOrder(int $productId, int $quantity = 1): Checkout
    {
        return app(CheckoutService::class)->create(
            [['product_id' => $productId, 'quantity' => $quantity]],
            (string) Str::uuid(),
            Checkout::METHOD_CASH,
            7,
        )['checkout'];
    }

    public function test_the_bar_is_never_counted_as_a_gerai(): void
    {
        $this->assertSame('13 gerai dan bar minuman', GeraiCount::phrase([...array_fill(0, 13, true), false]));
        $this->assertSame('2 gerai', GeraiCount::phrase([true, true]));
        $this->assertSame('bar minuman', GeraiCount::phrase([false]));
    }

    public function test_the_seeded_catalog_reads_thirteen_gerai_and_a_bar(): void
    {
        $this->seed();

        $this->get('/')->assertOk()->assertSee('13 gerai dan bar minuman')->assertDontSee('14 gerai');
        $this->get('/meja/3');
        $this->get(route('menu'))->assertOk()->assertSee('13 gerai dan bar minuman');
    }

    public function test_the_seed_uses_the_receipt_names_and_says_the_menus_are_samples(): void
    {
        $this->seed();

        $names = Tenant::query()->where('revenue_share_applies', true)->pluck('name');
        $this->assertCount(13, $names);
        $this->assertContains('Bakmi Lopui 93', $names);
        $this->assertContains('Zibo Shaokao', $names);
        // The manager's own lines on the receipt are not gerai (Batasan 1).
        $this->assertEmpty($names->filter(fn (string $name): bool => str_contains($name, 'Aice') || str_contains($name, 'Shisa')));

        $this->get('/')->assertSee('masih contoh, bukan daftar menu aslinya');
    }

    public function test_the_recap_lists_a_gerai_that_sold_nothing_and_keeps_the_totals(): void
    {
        [, , $sold] = $this->tenantWithProduct('Gerai Laku', 'gerai-laku', 7777);
        $this->tenantWithProduct('Gerai Sepi', 'gerai-sepi', 20000);
        [$bar, , $drink] = $this->tenantWithProduct('Bar', 'bar', 10000);
        $bar->update(['revenue_share_applies' => false]);

        $payments = app(PaymentService::class);
        $payments->confirmCash($this->cashOrder($sold->id), $this->staff('cashier'));
        $payments->confirmCash($this->cashOrder($drink->id), $this->staff('cashier'));

        $this->actingAs($this->staff('operator'))->get(route('pengelola.bagi-hasil'))
            ->assertOk()
            ->assertSee('Gerai Sepi')
            ->assertViewHas('summary', fn (array $summary): bool => array_column($summary['rows'], 'gross_amount', 'tenant_name') === ['Gerai Laku' => 7777, 'Gerai Sepi' => 0]
                && $summary['totals']['tenant_share'] + $summary['totals']['platform_fee'] === 7777
                && $summary['totals']['exempt_gross_amount'] === 10000);
    }

    public function test_the_recap_file_matches_the_page_and_escapes_formulas(): void
    {
        [, , $product] = $this->tenantWithProduct('=1+1', 'gerai-aneh', 50001);
        [$bar] = $this->tenantWithProduct('Bar', 'bar', 10000);
        $bar->update(['revenue_share_applies' => false]);
        app(PaymentService::class)->confirmCash($this->cashOrder($product->id), $this->staff('cashier'));

        $csv = $this->actingAs($this->staff('operator'))
            ->get(route('pengelola.bagi-hasil.ekspor'))->assertOk()->streamedContent();

        $this->assertStringContainsString(";'=1+1;80:20;1;50001;40001;10000", $csv);
        $this->assertStringContainsString('Bar;"tanpa bagi hasil";0;0;;', $csv);
    }

    public function test_the_recap_file_is_only_for_the_pengelola(): void
    {
        $this->get(route('pengelola.bagi-hasil.ekspor'))->assertRedirect(route('masuk'));
        $this->actingAs($this->staff('cashier'))->get(route('pengelola.bagi-hasil.ekspor'))->assertForbidden();
    }

    public function test_paid_history_uses_the_payment_day_like_the_recap(): void
    {
        [, , $product] = $this->tenantWithProduct();

        Carbon::setTestNow(Carbon::parse('2026-12-19 23:58', 'Asia/Jakarta'));
        $checkout = $this->cashOrder($product->id);
        Carbon::setTestNow(Carbon::parse('2026-12-20 00:03', 'Asia/Jakarta'));
        app(PaymentService::class)->confirmCash($checkout, $this->staff('cashier'));

        $operator = $this->staff('operator');
        $day = fn (string $date, array $more = []): string => route('pengelola.pesanan', ['dari' => $date, 'sampai' => $date, ...$more]);

        $this->actingAs($operator)->get($day('2026-12-20', ['status' => 'paid']))->assertSee($checkout->order_code);
        $this->actingAs($operator)->get($day('2026-12-19', ['status' => 'paid']))->assertDontSee($checkout->order_code);
        $this->actingAs($operator)->get($day('2026-12-19'))->assertSee($checkout->order_code);
    }

    public function test_a_customer_finds_the_order_again_until_another_table_is_opened(): void
    {
        [, , $product] = $this->tenantWithProduct();

        $this->get('/meja/5');
        $this->post(route('keranjang.tambah'), ['product_id' => $product->id]);
        $this->get(route('pesanan.baru'));
        $this->post(route('pesanan.buat'), ['metode' => 'cash', 'token' => session('token_pesanan')]);
        $code = Checkout::query()->sole()->order_code;

        $this->get(route('menu'))->assertSee($code)->assertSee('Menunggu pembayaran');

        // The same QR code scanned again keeps it; another table is another party.
        $this->get('/meja/5');
        $this->get(route('menu'))->assertSee($code);
        $this->get('/meja/6');
        $this->get(route('menu'))->assertDontSee($code);
    }

    public function test_an_unknown_table_explains_itself_in_indonesian(): void
    {
        $this->get('/meja/9999')->assertNotFound()->assertSee('Nomor meja ini tidak dikenal');
        $this->actingAs($this->staff('cashier'))->get(route('pengelola.index'))
            ->assertForbidden()->assertSee('Setiap peran hanya bisa membuka halamannya sendiri');
    }

    public function test_the_kiosk_menu_shows_the_running_order_and_two_payment_choices(): void
    {
        [, , $product] = $this->tenantWithProduct('Gerai Satu', 'gerai-satu', 30000);

        $this->get('/meja/5');
        $this->get(route('menu'))->assertOk()->assertSee('Masih kosong')->assertDontSee('Lihat pesanan');

        $this->post(route('keranjang.tambah'), ['product_id' => $product->id]);
        $this->get(route('menu'))->assertSee('Lihat pesanan')->assertSee('Rp 30.000');
        $this->get(route('menu.produk', $product))->assertOk()->assertSee('name="quantity"', false);

        // One tap on a payment card places the order: the button itself carries the method.
        $this->get(route('pesanan.baru'))
            ->assertSee('name="metode" value="qris"', false)
            ->assertSee('name="metode" value="cash"', false);
    }

    public function test_an_order_queued_on_an_earlier_day_shows_its_date_and_time(): void
    {
        [$tenant, , $product] = $this->tenantWithProduct();
        $manager = $this->managerFor($tenant)['user'];

        Carbon::setTestNow(Carbon::parse('2026-12-18 20:00', 'Asia/Jakarta'));
        app(PaymentService::class)->confirmCash($this->cashOrder($product->id), $this->staff('cashier'));
        $this->actingAs($manager)->post(route('gerai.proses', $tenant->orders()->sole()));

        Carbon::setTestNow(Carbon::parse('2026-12-20 18:00', 'Asia/Jakarta'));
        $this->actingAs($manager)->get(route('gerai.index'))
            ->assertSee('18 Des, 20.00 WIB')->assertDontSee('@jam');
    }

    public function test_form_errors_are_in_indonesian(): void
    {
        $this->from(route('masuk'))->post(route('masuk'), ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email' => 'Email wajib diisi.', 'password' => 'Kata sandi wajib diisi.']);
        $this->assertSame(0, Tenant::query()->count());
    }
}
