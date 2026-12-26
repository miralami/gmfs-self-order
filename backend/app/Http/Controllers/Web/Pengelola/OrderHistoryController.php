<?php

namespace App\Http\Controllers\Web\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\Tenant;
use App\Models\TenantOrder;
use App\Support\BusinessDay;
use App\Support\Csv;
use App\Support\OrderSearch;
use App\Support\OrderStatus;
use App\Support\Period;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengelola: every order with filters, and a CSV export for Excel.
 */
class OrderHistoryController extends Controller
{
    /** Filter value: paid, but at least one gerai has not started on it. */
    public const WAITING_GERAI = 'menunggu-gerai';

    public function index(Request $request): View
    {
        $period = Period::fromRequest($request);

        return view('staf.pengelola.pesanan', [
            'period' => $period,
            'everyDate' => OrderSearch::code((string) $request->query('cari', '')) !== null,
            'filters' => $request->only(['gerai', 'metode', 'status', 'cari']),
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name']),
            'total' => (int) $this->filtered($request, $period)->sum('total_amount'),
            'checkouts' => $this->filtered($request, $period)
                ->with(['tenantOrders.tenant:id,name', 'items.addons'])
                ->latest('id')
                ->paginate(30)
                ->withQueryString(),
        ]);
    }

    /**
     * Fitur tambahan DM-23: one order with every stored amount and its payment, to
     * settle a question about it on the spot.
     */
    public function show(Checkout $checkout): View
    {
        return view('staf.pengelola.pesanan-rincian', [
            'checkout' => $checkout->load(['tenantOrders.tenant', 'items.addons', 'paymentAttempts' => fn ($query) => $query->orderBy('attempt_no')->with('confirmedBy:id,name')]),
        ]);
    }

    /**
     * One row per gerai order, so the file can be summed per gerai in Excel.
     * Semicolon-separated with a UTF-8 BOM, which Excel with an Indonesian
     * locale opens correctly. Cells that start like a formula are escaped.
     */
    public function export(Request $request): StreamedResponse
    {
        $period = Period::fromRequest($request);
        $checkoutIds = $this->filtered($request, $period)->pluck('id');
        $tenantFilter = $request->integer('gerai') ?: null;

        $orders = TenantOrder::query()
            ->whereIn('checkout_id', $checkoutIds)
            ->when($tenantFilter, fn (Builder $query) => $query->where('tenant_id', $tenantFilter))
            ->with(['tenant:id,name', 'checkout:id,order_code,table_number,payment_method,status,created_at,paid_at'])
            ->orderBy('checkout_id')
            ->get();

        $filename = 'pesanan-gmfs-'.$period['from'].'-sampai-'.$period['to'].'.csv';

        return response()->streamDownload(function () use ($orders): void {
            $out = fopen('php://output', 'w');
            fwrite($out, Csv::BOM);
            fputcsv($out, ['Tanggal', 'Jam', 'Kode pesanan', 'Kode gerai', 'Gerai', 'Meja', 'Metode', 'Status', 'Penjualan', 'Hak gerai 80%', 'Pengelola 20%'], ';');

            foreach ($orders as $order) {
                $created = $order->checkout?->created_at?->timezone('Asia/Jakarta');

                fputcsv($out, array_map(Csv::safeCell(...), [
                    $created?->format('Y-m-d'),
                    $created?->format('H:i'),
                    $order->checkout?->order_code,
                    $order->public_code,
                    $order->tenant?->name,
                    $order->checkout?->table_number,
                    $order->checkout?->payment_method === Checkout::METHOD_CASH ? 'Tunai' : 'QRIS',
                    OrderStatus::tenantOrder($order->status),
                    $order->total_amount,
                    $order->tenant_share_amount,
                    $order->platform_fee_amount,
                ]), ';');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array{from: string, to: string, label: string}  $period
     * @return Builder<Checkout>
     */
    private function filtered(Request $request, array $period): Builder
    {
        $search = trim((string) $request->query('cari', ''));

        // Paid orders follow the payment time, the same clock as the bagi hasil
        // recap, so an order placed at 23.58 and paid at 00.03 is on one day in both.
        $clock = $request->query('status') === 'paid' ? 'paid_at' : 'created_at';

        // A code is looked up in every date: whoever holds it rarely knows the day.
        $everyDate = OrderSearch::code($search) !== null;

        return Checkout::query()
            ->unless($everyDate, fn (Builder $query) => $query
                ->where($clock, '>=', BusinessDay::start($period['from']))
                ->where($clock, '<', BusinessDay::end($period['to'])))
            ->when($request->integer('gerai'), fn (Builder $query, int $tenantId) => $query->whereHas('tenantOrders', fn (Builder $inner) => $inner->where('tenant_id', $tenantId)))
            ->when(in_array($request->query('metode'), [Checkout::METHOD_QRIS, Checkout::METHOD_CASH], true), fn (Builder $query) => $query->where('payment_method', $request->query('metode')))
            ->when($request->query('status') === self::WAITING_GERAI, fn (Builder $query) => $query->whereHas('tenantOrders', fn (Builder $inner) => $inner->where('status', TenantOrder::STATUS_PAID)))
            ->when(in_array($request->query('status'), ['unpaid', 'paid', 'expired', 'cancelled'], true), fn (Builder $query) => $query->where('status', $request->query('status')))
            ->tap(fn (Builder $query) => OrderSearch::apply($query, $search));
    }
}
