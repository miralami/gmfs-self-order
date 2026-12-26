<?php

namespace App\Http\Controllers\Web\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\CheckoutItem;
use App\Models\Ingredient;
use App\Models\Tenant;
use App\Models\TenantOrder;
use App\Services\SettlementService;
use App\Support\BusinessDay;
use App\Support\GeraiCount;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengelola: one-screen summary for a period (default today).
 * "Menu terlaris" is a sales count, not a recommendation (Batasan 8).
 */
class DashboardController extends Controller
{
    public function index(Request $request, SettlementService $settlementService): View
    {
        $today = BusinessDay::today();
        $period = $request->has('dari')
            ? Period::fromRequest($request)
            : ['from' => $today->toDateString(), 'to' => $today->toDateString(), 'note' => null, 'running' => true, 'label' => 'Hari ini, '.$today->translatedFormat('j M Y')];

        $from = BusinessDay::start($period['from']);
        $to = BusinessDay::end($period['to']);

        $paid = Checkout::query()->where('status', 'paid')->where('paid_at', '>=', $from)->where('paid_at', '<', $to);

        $topItems = CheckoutItem::query()
            ->join('checkouts', 'checkouts.id', '=', 'checkout_items.checkout_id')
            ->join('tenants', 'tenants.id', '=', 'checkout_items.tenant_id')
            ->where('checkouts.status', 'paid')
            ->where('checkouts.paid_at', '>=', $from)
            ->where('checkouts.paid_at', '<', $to)
            ->selectRaw('checkout_items.product_name, tenants.name as tenant_name, sum(checkout_items.quantity) as sold, sum(checkout_items.line_total) as revenue')
            ->groupBy('checkout_items.product_name', 'tenants.name')
            ->orderByDesc('sold')
            ->limit(5)
            ->get();

        return view('staf.pengelola.ringkasan', [
            'period' => $period,
            'summary' => $settlementService->summary($period['from'], $period['to']),
            'paidCount' => (clone $paid)->count(),
            'cashCount' => (clone $paid)->where('payment_method', Checkout::METHOD_CASH)->count(),
            'waitingCount' => Checkout::query()->where('status', 'unpaid')->where('expires_at', '>', now())->count(),
            // Orders, not gerai slips, so the number equals the list behind the link.
            'unprocessedCount' => TenantOrder::query()->where('status', TenantOrder::STATUS_PAID)->distinct()->count('checkout_id'),
            'unprocessedSince' => TenantOrder::query()->where('status', TenantOrder::STATUS_PAID)->min('paid_at'),
            'recent' => Checkout::query()->with('tenantOrders.tenant:id,name')->latest('id')->limit(6)->get(),
            'topItems' => $topItems,
            'lowStock' => Ingredient::query()
                ->with('tenant:id,name')
                ->where('is_active', true)
                ->whereColumn('stock', '<=', 'low_stock_threshold')
                ->orderBy('stock')
                ->limit(10)
                ->get(),
            'activeTenants' => GeraiCount::phrase(Tenant::query()->where('is_active', true)->pluck('revenue_share_applies')),
        ]);
    }
}
