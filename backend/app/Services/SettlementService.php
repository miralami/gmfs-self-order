<?php

namespace App\Services;

use App\Models\CheckoutItem;
use App\Models\TenantOrder;
use App\Models\User;
use App\Support\BusinessDay;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SettlementService
{
    /**
     * Cross-tenant settlement summary for the operator.
     *
     * Only paid tenant orders count. The split was fixed when the payment was
     * confirmed (see PaymentService::markPaid), so the numbers here are a
     * replay of stored values, not a new calculation.
     *
     * Gerai without revenue sharing (the manager-owned bar) are reported in
     * `exempt_rows` and stay out of the 80:20 totals.
     *
     * @return array{rows: array<int, array<string, mixed>>, exempt_rows: array<int, array<string, mixed>>, totals: array<string, int>, platform_fee_percent: int}
     */
    public function summary(?string $fromDate, ?string $toDate): array
    {
        $query = $this->paidOrders(TenantOrder::query(), $fromDate, $toDate)
            ->selectRaw('tenant_id, count(*) as order_count, sum(total_amount) as gross_amount, sum(tenant_share_amount) as tenant_share, sum(platform_fee_amount) as platform_fee')
            ->with('tenant:id,name,revenue_share_applies')
            ->groupBy('tenant_id');

        $allRows = $query->get()
            ->map(fn (TenantOrder $order): array => [
                'tenant_id' => $order->tenant_id,
                'tenant_name' => $order->tenant?->name,
                'revenue_share_applies' => $order->tenant?->revenue_share_applies !== false,
                'order_count' => (int) $order->order_count,
                'gross_amount' => (int) $order->gross_amount,
                'tenant_share' => (int) $order->tenant_share,
                'platform_fee' => (int) $order->platform_fee,
            ])
            ->sortBy('tenant_name')
            ->values();

        $rows = $allRows->where('revenue_share_applies', true)->values()->all();
        $exemptRows = $allRows->where('revenue_share_applies', false)->values()->all();

        return [
            'rows' => $rows,
            'exempt_rows' => $exemptRows,
            'totals' => [
                'order_count' => array_sum(array_column($rows, 'order_count')),
                'gross_amount' => array_sum(array_column($rows, 'gross_amount')),
                'tenant_share' => array_sum(array_column($rows, 'tenant_share')),
                'platform_fee' => array_sum(array_column($rows, 'platform_fee')),
                'exempt_gross_amount' => array_sum(array_column($exemptRows, 'gross_amount')),
            ],
            'platform_fee_percent' => (int) config('kiosk.platform_fee_percent', 20),
        ];
    }

    /**
     * Every paid order behind one gerai's recap row, oldest first, with only that
     * gerai's items. The caller passes a query already limited to the gerai; amounts
     * are the stored ones, so the sum always equals the recap.
     *
     * @param  Builder<TenantOrder>  $query
     * @return Collection<int, TenantOrder>
     */
    public function statement(Builder $query, ?string $fromDate, ?string $toDate): Collection
    {
        $orders = $this->paidOrders($query, $fromDate, $toDate)
            ->with('checkout:id,order_code,table_number,payment_method')
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        $items = CheckoutItem::query()
            ->with('addons')
            ->whereIn('checkout_id', $orders->pluck('checkout_id'))
            ->whereIn('tenant_id', $orders->pluck('tenant_id')->unique())
            ->get()
            ->groupBy(fn (CheckoutItem $item): string => $item->checkout_id.':'.$item->tenant_id);

        return $orders->each(fn (TenantOrder $order) => $order->setRelation('items', $items->get($order->checkout_id.':'.$order->tenant_id, collect())));
    }

    /**
     * Revenue of the gerai the user manages, for the gerai dashboard. The query
     * starts from visibleTo(), so a gerai account can only ever sum its own orders.
     *
     * @return array{order_count: int, gross_amount: int, tenant_share: int, platform_fee: int}
     */
    public function tenantRevenue(User $user, ?string $fromDate, ?string $toDate): array
    {
        $totals = $this->paidOrders(TenantOrder::query()->visibleTo($user), $fromDate, $toDate)
            ->selectRaw('count(*) as order_count, coalesce(sum(total_amount), 0) as gross_amount, coalesce(sum(tenant_share_amount), 0) as tenant_share, coalesce(sum(platform_fee_amount), 0) as platform_fee')
            ->first();

        return [
            'order_count' => (int) ($totals->order_count ?? 0),
            'gross_amount' => (int) ($totals->gross_amount ?? 0),
            'tenant_share' => (int) ($totals->tenant_share ?? 0),
            'platform_fee' => (int) ($totals->platform_fee ?? 0),
        ];
    }

    /**
     * @param  Builder<TenantOrder>  $query
     * @return Builder<TenantOrder>
     */
    private function paidOrders(Builder $query, ?string $fromDate, ?string $toDate): Builder
    {
        $query->whereIn('status', [TenantOrder::STATUS_PAID, TenantOrder::STATUS_QUEUED])
            ->whereNotNull('paid_at');

        if ($fromDate) {
            $query->where('paid_at', '>=', BusinessDay::start($fromDate));
        }

        if ($toDate) {
            $query->where('paid_at', '<', BusinessDay::end($toDate));
        }

        return $query;
    }
}
