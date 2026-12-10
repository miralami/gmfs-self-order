<?php

namespace Tests\Feature;

use App\Exceptions\IdempotencyConflictException;
use App\Models\Checkout;
use App\Models\PaymentAttempt;
use App\Models\TenantOrder;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use App\Services\SettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesKiosk;
use Tests\TestCase;

class CashPaymentAndBarTest extends TestCase
{
    use CreatesKiosk;
    use RefreshDatabase;

    private function cashier(): User
    {
        return User::query()->create([
            'name' => 'Kasir',
            'email' => 'kasir@example.test',
            'password' => 'password',
            'role' => 'cashier',
        ]);
    }

    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    private function cashCheckout(array $items, int $tableNumber = 7): Checkout
    {
        return app(CheckoutService::class)
            ->create($items, (string) Str::uuid(), Checkout::METHOD_CASH, $tableNumber)['checkout'];
    }

    public function test_a_cash_checkout_waits_for_the_cashier_with_one_pending_cash_attempt(): void
    {
        [, , $product] = $this->tenantWithProduct('Gerai Satu', 'gerai-satu', 30000);

        $checkout = $this->cashCheckout([['product_id' => $product->id, 'quantity' => 1]]);

        $this->assertSame('unpaid', $checkout->status);
        $this->assertSame(7, $checkout->table_number);
        $this->assertNotNull($checkout->order_code);
        $this->assertSame(1, $checkout->paymentAttempts()->count());
        $this->assertSame(PaymentAttempt::GATEWAY_CASH, $checkout->paymentAttempts()->first()->gateway);
        $this->assertSame(TenantOrder::STATUS_UNPAID, $checkout->tenantOrders()->first()->status);
    }

    public function test_the_cashier_confirmation_pays_and_splits_once_and_a_second_confirmation_changes_nothing(): void
    {
        [, , $first] = $this->tenantWithProduct('Gerai Satu', 'gerai-satu', 12345);
        [, , $second] = $this->tenantWithProduct('Gerai Dua', 'gerai-dua', 20000);
        $cashier = $this->cashier();
        $checkout = $this->cashCheckout([
            ['product_id' => $first->id, 'quantity' => 1],
            ['product_id' => $second->id, 'quantity' => 1],
        ]);

        $payments = app(PaymentService::class);

        $this->assertSame('paid', $payments->confirmCash($checkout, $cashier));
        $settledAt = $checkout->paymentAttempts()->first()->settled_at;

        $this->assertSame('already_paid', $payments->confirmCash($checkout, $cashier));

        $attempt = $checkout->paymentAttempts()->first();
        $this->assertSame(PaymentAttempt::STATUS_SETTLED, $attempt->status);
        $this->assertSame($cashier->id, $attempt->confirmed_by);
        $this->assertEquals($settledAt, $attempt->settled_at);

        $odd = $checkout->tenantOrders()->where('total_amount', 12345)->first();
        $this->assertSame(TenantOrder::STATUS_PAID, $odd->status);
        $this->assertSame(2469, $odd->platform_fee_amount);
        $this->assertSame(9876, $odd->tenant_share_amount);
        $this->assertSame(2, $checkout->tenantOrders()->where('status', TenantOrder::STATUS_PAID)->count());
    }

    public function test_an_expired_cash_checkout_cannot_be_confirmed(): void
    {
        [, , $product] = $this->tenantWithProduct();
        $checkout = $this->cashCheckout([['product_id' => $product->id, 'quantity' => 1]]);

        $this->travel((int) config('kiosk.cash_checkout_ttl_minutes') + 1)->minutes();

        $this->assertSame('expired', app(PaymentService::class)->confirmCash($checkout, $this->cashier()));
        $this->assertSame('unpaid', $checkout->fresh()->status);
        $this->assertSame(0, TenantOrder::query()->where('status', TenantOrder::STATUS_PAID)->count());
    }

    public function test_a_signed_gateway_event_cannot_settle_a_cash_attempt(): void
    {
        [, , $product] = $this->tenantWithProduct();
        $checkout = $this->cashCheckout([['product_id' => $product->id, 'quantity' => 1]]);
        $attempt = $checkout->paymentAttempts()->first();

        $this->postJson('/api/v1/payments/midtrans/notification', $this->notificationPayload($attempt))
            ->assertOk()
            ->assertJsonPath('outcome', 'ignored');

        $this->assertSame('unpaid', $checkout->fresh()->status);
    }

    public function test_a_cash_checkout_cannot_open_a_qris_attempt(): void
    {
        [, , $product] = $this->tenantWithProduct();
        $checkout = $this->cashCheckout([['product_id' => $product->id, 'quantity' => 1]]);

        $this->postJson("/api/v1/checkouts/{$checkout->reference}/payment-attempts")
            ->assertStatus(422);

        $this->assertSame(1, $checkout->paymentAttempts()->count());
    }

    public function test_reusing_a_key_with_another_payment_method_is_a_conflict(): void
    {
        [, , $product] = $this->tenantWithProduct();
        $items = [['product_id' => $product->id, 'quantity' => 1]];
        $key = (string) Str::uuid();
        $service = app(CheckoutService::class);

        $service->create($items, $key, Checkout::METHOD_QRIS, 3);

        $this->expectException(IdempotencyConflictException::class);
        $service->create($items, $key, Checkout::METHOD_CASH, 3);
    }

    public function test_bar_orders_keep_the_whole_amount_and_stay_out_of_the_revenue_share_totals(): void
    {
        [, , $food] = $this->tenantWithProduct('Gerai Satu', 'gerai-satu', 50000);
        [$bar, , $drink] = $this->tenantWithProduct('Bar GMFS', 'bar', 25000);
        $bar->update(['revenue_share_applies' => false]);

        $checkout = $this->cashCheckout([
            ['product_id' => $food->id, 'quantity' => 1],
            ['product_id' => $drink->id, 'quantity' => 2],
        ]);
        app(PaymentService::class)->confirmCash($checkout, $this->cashier());

        $barOrder = $checkout->tenantOrders()->where('tenant_id', $bar->id)->first();
        $this->assertSame(0, $barOrder->platform_fee_amount);
        $this->assertSame(50000, $barOrder->tenant_share_amount);

        $summary = app(SettlementService::class)->summary(null, null);
        $this->assertCount(1, $summary['rows']);
        $this->assertCount(1, $summary['exempt_rows']);
        $this->assertSame(50000, $summary['totals']['gross_amount']);
        $this->assertSame(10000, $summary['totals']['platform_fee']);
        $this->assertSame(50000, $summary['totals']['exempt_gross_amount']);
    }

    public function test_a_settled_qris_attempt_is_not_rewritten_by_a_second_settlement_event(): void
    {
        $this->fakeSuccessfulCharge();
        [, , $product] = $this->tenantWithProduct();
        $reference = $this->placeCheckout([['product_id' => $product->id, 'quantity' => 1]])->json('data.reference');
        $attempt = Checkout::query()->where('reference', $reference)->first()->paymentAttempts()->first();

        $this->postJson('/api/v1/payments/midtrans/notification', $this->notificationPayload($attempt))
            ->assertJsonPath('outcome', 'paid');
        $this->postJson('/api/v1/payments/midtrans/notification', $this->notificationPayload($attempt, statusCode: '201'))
            ->assertJsonPath('outcome', 'already_paid');

        $this->assertSame(PaymentAttempt::STATUS_SETTLED, $attempt->fresh()->status);
    }

    public function test_an_order_paid_after_midnight_wib_counts_for_that_day(): void
    {
        [, , $product] = $this->tenantWithProduct('Gerai Satu', 'gerai-satu', 40000);
        $this->travelTo(Carbon::parse('2026-12-12 01:30', 'Asia/Jakarta'));

        $checkout = $this->cashCheckout([['product_id' => $product->id, 'quantity' => 1]]);
        app(PaymentService::class)->confirmCash($checkout, $this->cashier());

        $sameDay = app(SettlementService::class)->summary('2026-12-12', '2026-12-12');
        $dayBefore = app(SettlementService::class)->summary('2026-12-11', '2026-12-11');

        $this->assertSame(40000, $sameDay['totals']['gross_amount']);
        $this->assertSame(0, $dayBefore['totals']['gross_amount']);
    }
}
