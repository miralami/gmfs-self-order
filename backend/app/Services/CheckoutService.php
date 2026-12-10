<?php

namespace App\Services;

use App\Exceptions\IdempotencyConflictException;
use App\Models\Checkout;
use App\Models\CheckoutItem;
use App\Models\CheckoutItemAddon;
use App\Models\PaymentAttempt;
use App\Models\TenantOrder;
use App\Support\UniqueViolation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly InventoryService $inventory,
    ) {}

    /**
     * Create one checkout and its per-tenant child orders.
     *
     * Order splitting happens here, at checkout time, not at payment time. The
     * tenant order therefore exists as `unpaid` immediately, but it can only be
     * moved to the preparation queue after the payment is confirmed.
     *
     * A cash checkout also gets its pending cash attempt here, so the cashier has
     * exactly one record to confirm and the same row-lock path as QRIS applies.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $items
     * @return array{checkout: Checkout, replayed: bool}
     *
     * @throws IdempotencyConflictException
     */
    public function create(
        array $items,
        string $idempotencyKey,
        string $paymentMethod = Checkout::METHOD_QRIS,
        ?int $tableNumber = null,
    ): array {
        $requestHash = $this->requestHash($items, $paymentMethod, $tableNumber);

        $existing = Checkout::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($existing !== null) {
            $this->assertSameRequest($existing, $requestHash);

            return ['checkout' => $existing, 'replayed' => true];
        }

        try {
            $checkout = $this->createNewCheckout($items, $idempotencyKey, $requestHash, $paymentMethod, $tableNumber);
        } catch (QueryException $exception) {
            if (! UniqueViolation::matches($exception)) {
                throw $exception;
            }

            // Two identical requests raced. The database kept one; return it.
            $existing = Checkout::query()->where('idempotency_key', $idempotencyKey)->first();

            if ($existing === null) {
                throw $exception;
            }

            $this->assertSameRequest($existing, $requestHash);

            return ['checkout' => $existing, 'replayed' => true];
        }

        return ['checkout' => $checkout, 'replayed' => false];
    }

    /**
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $items
     */
    private function createNewCheckout(
        array $items,
        string $idempotencyKey,
        string $requestHash,
        string $paymentMethod,
        ?int $tableNumber,
    ): Checkout {
        $quote = $this->cartService->quote($items);
        $ttlMinutes = $paymentMethod === Checkout::METHOD_CASH
            ? (int) config('kiosk.cash_checkout_ttl_minutes', 30)
            : (int) config('kiosk.checkout_ttl_minutes', 15);

        return DB::transaction(function () use ($quote, $idempotencyKey, $requestHash, $ttlMinutes, $paymentMethod, $tableNumber): Checkout {
            $checkout = Checkout::query()->create([
                'reference' => (string) Str::uuid(),
                'order_code' => $this->publicCode(),
                'idempotency_key' => $idempotencyKey,
                'request_hash' => $requestHash,
                'total_amount' => $quote['grand_total'],
                'payment_method' => $paymentMethod,
                'table_number' => $tableNumber,
                'status' => 'unpaid',
                'expires_at' => now()->addMinutes($ttlMinutes),
            ]);

            if ($paymentMethod === Checkout::METHOD_CASH) {
                $checkout->paymentAttempts()->create([
                    'attempt_no' => 1,
                    'gateway' => PaymentAttempt::GATEWAY_CASH,
                    'payment_method' => Checkout::METHOD_CASH,
                    'gateway_order_id' => 'CASH-'.str_replace('-', '', $checkout->reference),
                    'status' => PaymentAttempt::STATUS_PENDING,
                    'amount' => $checkout->total_amount,
                    'expires_at' => $checkout->expires_at,
                ]);
            }

            foreach ($quote['items'] as $item) {
                $checkoutItem = CheckoutItem::query()->create([
                    'checkout_id' => $checkout->id,
                    'tenant_id' => $item['tenant_id'],
                    'outlet_id' => $item['outlet_id'],
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'unit_price' => $item['unit_price'],
                    'addons_amount' => $item['addons_amount'],
                    'quantity' => $item['quantity'],
                    'line_total' => $item['line_total'],
                ]);

                foreach ($item['addons'] as $addon) {
                    CheckoutItemAddon::query()->create([
                        'checkout_item_id' => $checkoutItem->id,
                        'addon_id' => $addon['addon_id'],
                        'addon_name' => $addon['name'],
                        'price' => $addon['price'],
                    ]);
                }
            }

            // Same transaction: if the stock is short, the whole checkout rolls back.
            $this->inventory->reserve($checkout, $quote['items']);

            foreach ($quote['tenant_totals'] as $tenantId => $tenantTotal) {
                $outletId = collect($quote['items'])->firstWhere('tenant_id', $tenantId)['outlet_id'];

                TenantOrder::query()->create([
                    'checkout_id' => $checkout->id,
                    'tenant_id' => $tenantId,
                    'outlet_id' => $outletId,
                    'public_code' => $this->publicCode(),
                    'total_amount' => $tenantTotal,
                    'status' => TenantOrder::STATUS_UNPAID,
                ]);
            }

            return $checkout->fresh(['items', 'tenantOrders']);
        });
    }

    /**
     * A key may be replayed, but only for the same cart. Reusing it for a different
     * cart is a client bug and must not be silently accepted.
     *
     * @throws IdempotencyConflictException
     */
    private function assertSameRequest(Checkout $checkout, string $requestHash): void
    {
        if (! hash_equals($checkout->request_hash, $requestHash)) {
            throw new IdempotencyConflictException;
        }
    }

    /**
     * Canonical form of the request, so item order does not change the hash. The
     * payment method and table are part of it: reusing a key with a different
     * method or table is a different request, not a replay.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $items
     */
    private function requestHash(array $items, string $paymentMethod, ?int $tableNumber): string
    {
        $normalized = collect($items)
            ->map(fn (array $item): array => [
                'product_id' => (int) $item['product_id'],
                'quantity' => (int) $item['quantity'],
                'addon_ids' => collect($item['addon_ids'] ?? [])->map(fn ($id): int => (int) $id)->unique()->sort()->values()->all(),
            ])
            ->sortBy(fn (array $item): string => $item['product_id'].':'.implode(',', $item['addon_ids']))
            ->values()
            ->all();

        return hash('sha256', (string) json_encode([
            'items' => $normalized,
            'payment_method' => $paymentMethod,
            'table_number' => $tableNumber,
        ]));
    }

    private function publicCode(): string
    {
        $prefix = (string) config('kiosk.order_code_prefix', 'GMFS');

        return $prefix.'-'.Str::upper(Str::substr(Str::ulid()->toBase32(), -6));
    }
}
