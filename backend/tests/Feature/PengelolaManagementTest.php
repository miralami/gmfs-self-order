<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Checkout;
use App\Models\Tenant;
use App\Models\TenantOrder;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesKiosk;
use Tests\TestCase;

class PengelolaManagementTest extends TestCase
{
    use CreatesKiosk;
    use RefreshDatabase;

    private function pengelola(): User
    {
        return User::query()->create(['name' => 'Pengelola', 'email' => 'pengelola@example.test', 'password' => 'password', 'role' => 'operator']);
    }

    private function paidCashOrder(int $productId): Checkout
    {
        $checkout = app(CheckoutService::class)->create([['product_id' => $productId, 'quantity' => 1]], (string) Str::uuid(), Checkout::METHOD_CASH, 4)['checkout'];
        $cashier = User::query()->firstOrCreate(['email' => 'kasir@example.test'], ['name' => 'Kasir', 'password' => 'password', 'role' => 'cashier']);
        app(PaymentService::class)->confirmCash($checkout, $cashier);

        return $checkout;
    }

    public function test_dashboard_history_and_csv_export(): void
    {
        [$tenant, , $product] = $this->tenantWithProduct('=HYPERLINK("x")', 'gerai-aneh', 30000);
        $checkout = $this->paidCashOrder($product->id);
        $admin = $this->pengelola();

        $this->actingAs($admin)->get(route('pengelola.index'))->assertOk()->assertSee('Menu terlaris')->assertSee($product->name);
        $this->actingAs($admin)->get(route('pengelola.pesanan', ['metode' => 'cash']))->assertOk()->assertSee($checkout->order_code);
        $this->actingAs($admin)->get(route('pengelola.pesanan', ['metode' => 'qris']))->assertOk()->assertDontSee($checkout->order_code);

        $csv = $this->actingAs($admin)->get(route('pengelola.pesanan.ekspor'))->assertOk()->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Tanggal;Jam;"Kode pesanan"', $csv);
        $this->assertStringContainsString($checkout->order_code, $csv);
        $this->assertStringContainsString(';30000;24000;6000', $csv);
        $this->assertStringNotContainsString(';=HYPERLINK', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_pengelola_creates_a_gerai_whose_account_can_log_in(): void
    {
        $this->actingAs($this->pengelola())->post(route('pengelola.gerai.store'), [
            'name' => 'Sate Baru',
            'revenue_share_applies' => '1',
            'account_name' => 'Penjaga Sate',
            'email' => 'sate@example.test',
            'password' => 'rahasia123',
        ])->assertSessionHas('status');

        $tenant = Tenant::query()->where('name', 'Sate Baru')->sole();
        $this->assertTrue($tenant->revenue_share_applies);
        $this->assertSame(1, $tenant->outlets()->count());

        auth()->logout();
        $this->post(route('masuk'), ['email' => 'sate@example.test', 'password' => 'rahasia123'])->assertRedirect(route('gerai.index'));
    }

    public function test_turning_revenue_share_off_only_affects_later_payments(): void
    {
        [$tenant, , $product] = $this->tenantWithProduct('Gerai Satu', 'gerai-satu', 50000);
        $first = $this->paidCashOrder($product->id);

        $this->actingAs($this->pengelola())->put(route('pengelola.gerai.update', $tenant), ['name' => 'Gerai Satu', 'is_active' => '1']);
        $this->assertFalse($tenant->fresh()->revenue_share_applies);

        $second = $this->paidCashOrder($product->id);

        $this->assertSame(10000, TenantOrder::query()->where('checkout_id', $first->id)->value('platform_fee_amount'));
        $this->assertSame(0, TenantOrder::query()->where('checkout_id', $second->id)->value('platform_fee_amount'));
    }

    public function test_a_deactivated_gerai_cannot_be_ordered_from(): void
    {
        [$tenant, , $product] = $this->tenantWithProduct();
        $this->actingAs($this->pengelola())->put(route('pengelola.gerai.update', $tenant), ['name' => $tenant->name, 'revenue_share_applies' => '1']);

        $this->expectException(ValidationException::class);
        app(CheckoutService::class)->create([['product_id' => $product->id, 'quantity' => 1]], (string) Str::uuid(), Checkout::METHOD_CASH, 1);
    }

    public function test_accounts_can_be_deactivated_but_not_yourself_or_the_last_pengelola(): void
    {
        $admin = $this->pengelola();
        $kasir = User::query()->create(['name' => 'Kasir', 'email' => 'kasir2@example.test', 'password' => 'password', 'role' => 'cashier']);

        $this->actingAs($admin)->post(route('pengelola.akun.aktif', $admin))->assertSessionHas('warning');
        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)->post(route('pengelola.akun.aktif', $kasir))->assertSessionHas('status');
        $this->assertFalse($kasir->fresh()->is_active);

        auth()->logout();
        $this->post(route('masuk'), ['email' => 'kasir2@example.test', 'password' => 'password'])->assertSessionHasErrors('email');

        $other = User::query()->create(['name' => 'P2', 'email' => 'p2@example.test', 'password' => 'password', 'role' => 'operator']);
        $this->actingAs($other)->post(route('pengelola.akun.aktif', $admin))->assertSessionHas('status');
        $this->assertFalse($admin->fresh()->is_active);
        $this->actingAs($other)->post(route('pengelola.akun.aktif', $other))->assertSessionHas('warning');
    }

    public function test_categories_and_access(): void
    {
        $admin = $this->pengelola();
        $this->actingAs($admin)->post(route('pengelola.kategori.store'), ['name' => 'Minuman', 'sort_order' => 2])->assertSessionHas('status');
        $category = Category::query()->where('name', 'Minuman')->sole();
        $this->actingAs($admin)->delete(route('pengelola.kategori.destroy', $category))->assertSessionHas('status');
        $this->assertSame(0, Category::query()->count());

        [$tenant] = $this->tenantWithProduct();
        $gerai = User::query()->create(['tenant_id' => $tenant->id, 'name' => 'G', 'email' => 'g@example.test', 'password' => 'password', 'role' => 'tenant_manager']);

        foreach (['pengelola.index', 'pengelola.pesanan', 'pengelola.gerai.index', 'pengelola.akun.index', 'pengelola.kategori.index', 'pengelola.menu'] as $route) {
            $this->actingAs($gerai)->get(route($route))->assertForbidden();
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }
}
