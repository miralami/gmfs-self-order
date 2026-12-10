<?php

namespace App\Http\Controllers\Web\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\CheckoutItem;
use App\Models\Ingredient;
use App\Models\Tenant;
use App\Services\SettlementService;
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
        $period = $request->has('dari')
            ? Period::fromRequest($request)
            : ['from' => now()->toDateString(), 'to' => now()->toDateString(), 'label' => 'Hari ini, '.now()->translatedFormat('j M Y')];

        $from = now()->parse($period['from'])->startOfDay();
        $to = now()->parse($period['to'])->endOfDay();

        $paid = Checkout::query()->where('status', 'paid')->whereBetween('paid_at', [$from, $to]);

        $topItems = CheckoutItem::query()
            ->join('checkouts', 'checkouts.id', '=', 'checkout_items.checkout_id')
            ->join('tenants', 'tenants.id', '=', 'checkout_items.tenant_id')
            ->where('checkouts.status', 'paid')
            ->whereBetween('checkouts.paid_at', [$from, $to])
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
            'topItems' => $topItems,
            'lowStock' => Ingredient::query()
                ->with('tenant:id,name')
                ->where('is_active', true)
                ->whereColumn('stock', '<=', 'low_stock_threshold')
                ->orderBy('stock')
                ->limit(10)
                ->get(),
            'activeTenants' => Tenant::query()->where('is_active', true)->count(),
        ]);
    }
}
