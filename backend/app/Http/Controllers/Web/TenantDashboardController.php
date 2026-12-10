<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CheckoutItem;
use App\Models\TenantOrder;
use App\Services\SettlementService;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Gerai: paid orders of this gerai only, the preparation queue, and its revenue.
 * Every query starts from visibleTo(), and the policy repeats the check.
 */
class TenantDashboardController extends Controller
{
    public function index(Request $request, SettlementService $settlementService): View
    {
        $user = $request->user();
        $period = Period::fromRequest($request);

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
            ->limit(20)
            ->get();

        return view('staf.gerai', [
            'tenant' => $user->tenant,
            'toProcess' => $toProcess,
            'queued' => $queued,
            'items' => $this->itemsFor($toProcess->concat($queued)),
            'revenue' => $settlementService->tenantRevenue($user, $period['from'], $period['to']),
            'period' => $period,
        ]);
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
            ->with('status', "Pesanan {$tenantOrder->public_code} masuk antrean persiapan.");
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
