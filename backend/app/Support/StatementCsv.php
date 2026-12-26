<?php

namespace App\Support;

use App\Models\CheckoutItem;
use App\Models\Tenant;
use App\Models\TenantOrder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The statement of one gerai (rincian bagi hasil) as a file for Excel, closed by
 * the same total row as the page.
 */
class StatementCsv
{
    /**
     * @param  array{from: string, to: string}  $period
     * @param  Collection<int, TenantOrder>  $orders
     */
    public static function download(Tenant $tenant, array $period, Collection $orders): StreamedResponse
    {
        $filename = 'rincian-'.$tenant->slug.'-'.$period['from'].'-sampai-'.$period['to'].'.csv';

        return response()->streamDownload(function () use ($orders): void {
            $out = fopen('php://output', 'w');
            fwrite($out, Csv::BOM);
            fputcsv($out, ['Tanggal bayar', 'Jam', 'Kode pesanan', 'Kode gerai', 'Meja', 'Metode', 'Menu', 'Penjualan', 'Hak gerai 80%', 'Pengelola 20%'], ';');

            foreach ($orders as $order) {
                $paid = $order->paid_at?->timezone('Asia/Jakarta');
                fputcsv($out, array_map(Csv::safeCell(...), [
                    $paid?->format('Y-m-d'),
                    $paid?->format('H:i'),
                    $order->checkout?->order_code,
                    $order->public_code,
                    $order->checkout?->table_number,
                    $order->checkout?->isCash() ? 'Tunai' : 'QRIS',
                    self::items($order->items),
                    $order->total_amount,
                    $order->tenant_share_amount,
                    $order->platform_fee_amount,
                ]), ';');
            }

            fputcsv($out, ['Total', '', '', '', '', '', $orders->count().' pesanan', $orders->sum('total_amount'), $orders->sum('tenant_share_amount'), $orders->sum('platform_fee_amount')], ';');
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  Collection<int, CheckoutItem>  $items
     */
    public static function items(Collection $items): string
    {
        return $items->map(fn (CheckoutItem $item): string => $item->quantity.'× '.$item->product_name
            .($item->addons->isNotEmpty() ? ' (+ '.$item->addons->pluck('addon_name')->join(', ').')' : ''))->join(', ');
    }
}
