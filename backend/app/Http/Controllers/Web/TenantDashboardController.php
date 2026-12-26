<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CheckoutItem;
use App\Models\TenantOrder;
use App\Services\SettlementService;
use App\Support\BusinessDay;
use App\Support\Period;
use App\Support\StatementCsv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Gerai: paid orders of this gerai only, the preparation queue, and its revenue.
 * Every query starts from visibleTo(), and the policy repeats the check.
 */
class TenantDashboardController extends Controller
{
    public function index(Request $request, SettlementService $settlementService): View
    {
        $user = $request->user();
        $week = Period::presets()['Minggu ini'];

        $toProcess = TenantOrder::query()
            ->visibleTo($user)
            ->where('status', TenantOrder::STATUS_PAID)
            ->with('checkout:id,table_number,order_code')
            ->oldest('paid_at')
            ->limit(50)
            ->get();

        $queued = TenantOrder::query()
            ->visibleTo($user)
            ->where('status', TenantOrder::STATUS_QUEUED)
            ->with('checkout:id,table_number,order_code')
            ->latest('queued_at')
            ->limit(50)
            ->get();

        // Queued is the last state in this prototype, so older days would pile up here.
        [$today, $earlier] = $queued->partition(fn (TenantOrder $order): bool => $order->queued_at?->gte(BusinessDay::start(BusinessDay::today()->toDateString())) ?? false);

        return view('staf.gerai', [
            'tenant' => $user->tenant,
            'toProcess' => $toProcess,
            'queuedToday' => $today,
            'queuedEarlier' => $earlier->take(20),
            'items' => $this->itemsFor($toProcess->concat($queued)),
            'revenue' => $settlementService->tenantRevenue($user, $week['dari'], $week['sampai']),
        ]);
    }

    /**
     * The gerai's own statement: every paid order behind the 80:20 total, the same
     * page the pengelola sees for this gerai.
     */
    public function revenue(Request $request, SettlementService $settlementService): View
    {
        $user = $request->user();
        $period = Period::fromRequest($request);

        return view('staf.gerai.pendapatan', [
            'tenant' => $user->tenant,
            'period' => $period,
            'orders' => $settlementService->statement(TenantOrder::query()->visibleTo($user), $period['from'], $period['to']),
        ]);
    }

    public function exportRevenue(Request $request, SettlementService $settlementService): StreamedResponse
    {
        $user = $request->user();
        $period = Period::fromRequest($request);

        return StatementCsv::download(
            $user->tenant,
            $period,
            $settlementService->statement(TenantOrder::query()->visibleTo($user), $period['from'], $period['to']),
        );
    }

    public function queue(Request $request, TenantOrder $tenantOrder): RedirectResponse
    {
        $this->authorize('queuePreparation', $tenantOrder);

        if ($tenantOrder->status !== TenantOrder::STATUS_PAID || $tenantOrder->paid_at === null) {
            return redirect()->route('gerai.index')
                ->with('warning', 'Pesanan ini belum lunas atau sudah diproses.');
        }

        $tenantOrder->update([
            'status' => TenantOrder::STATUS_QUEUED,
            'queued_at' => now(),
        ]);

        return redirect()->route('gerai.index')
            ->with('status', "Pesanan {$tenantOrder->checkout?->order_code} meja {$tenantOrder->checkout?->table_number} masuk antrean persiapan.");
    }

    /**
     * Items keyed by "checkout_id:tenant_id", so an order never shows another gerai's items.
     *
     * @param  Collection<int, TenantOrder>  $orders
     * @return Collection<string, Collection<int, CheckoutItem>>
     */
    private function itemsFor(Collection $orders): Collection
    {
        if ($orders->isEmpty()) {
            return collect();
        }

        return CheckoutItem::query()
            ->with('addons')
            ->whereIn('checkout_id', $orders->pluck('checkout_id')->unique()->values())
            ->whereIn('tenant_id', $orders->pluck('tenant_id')->unique()->values())
            ->get()
            ->groupBy(fn (CheckoutItem $item): string => $item->checkout_id.':'.$item->tenant_id);
    }
}
