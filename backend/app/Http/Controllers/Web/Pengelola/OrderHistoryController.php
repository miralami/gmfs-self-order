<?php

namespace App\Http\Controllers\Web\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\Tenant;
use App\Models\TenantOrder;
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
    public function index(Request $request): View
    {
        $period = Period::fromRequest($request);

        return view('staf.pengelola.pesanan', [
            'period' => $period,
            'filters' => $request->only(['gerai', 'metode', 'status', 'cari']),
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name']),
            'checkouts' => $this->filtered($request, $period)
                ->with(['tenantOrders.tenant:id,name', 'items.addons'])
                ->latest('id')
                ->paginate(30)
                ->withQueryString(),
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
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Jam', 'Kode pesanan', 'Kode gerai', 'Gerai', 'Meja', 'Metode', 'Status', 'Total', 'Bagian gerai', 'Bagian pengelola'], ';');

            foreach ($orders as $order) {
                $created = $order->checkout?->created_at?->timezone('Asia/Jakarta');

                fputcsv($out, array_map([$this, 'safeCell'], [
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
     * Prevent CSV formula injection: gerai and menu names are user input.
     */
    public function safeCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @param  array{from: string, to: string, label: string}  $period
     * @return Builder<Checkout>
     */
    private function filtered(Request $request, array $period): Builder
    {
        $search = trim((string) $request->query('cari', ''));

        return Checkout::query()
            ->whereBetween('created_at', [now()->parse($period['from'])->startOfDay(), now()->parse($period['to'])->endOfDay()])
            ->when($request->integer('gerai'), fn (Builder $query, int $tenantId) => $query->whereHas('tenantOrders', fn (Builder $inner) => $inner->where('tenant_id', $tenantId)))
            ->when(in_array($request->query('metode'), [Checkout::METHOD_QRIS, Checkout::METHOD_CASH], true), fn (Builder $query) => $query->where('payment_method', $request->query('metode')))
            ->when(in_array($request->query('status'), ['unpaid', 'paid', 'expired', 'cancelled'], true), fn (Builder $query) => $query->where('status', $request->query('status')))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('order_code', 'like', '%'.strtoupper($search).'%');

                    if (ctype_digit($search)) {
                        $inner->orWhere('table_number', (int) $search);
                    }
                });
            });
    }
}
