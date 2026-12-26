{{-- Pesanan yang sudah masuk antrean persiapan. $orders, $items. --}}
<div class="card table-wrap">
    <table class="lipat">
        <thead><tr><th>Meja</th><th>Kode</th><th class="col-lebar">Pesanan</th><th>Lunas</th><th>Mulai</th></tr></thead>
        <tbody>
            @foreach ($orders as $order)
                <tr>
                    <td data-l="Meja"><strong class="big">{{ $order->checkout?->table_number ?? '-' }}</strong></td>
                    <td data-l="Kode" class="nowrap"><span class="mono">{{ $order->checkout?->order_code }}</span><div class="small muted">{{ $order->public_code }}</div></td>
                    <td data-l="Pesanan">
                        @foreach ($items->get($order->checkout_id.':'.$order->tenant_id, collect()) as $item)
                            <div><strong>{{ $item->quantity }}×</strong> {{ $item->product_name }}@if ($item->addons->isNotEmpty()) <strong>+ {{ $item->addons->pluck('addon_name')->join(', ') }}</strong>@endif</div>
                        @endforeach
                    </td>
                    <td data-l="Lunas" class="nowrap">{{ $order->paid_at?->isToday() ? '' : $order->paid_at?->translatedFormat('j M').', ' }}@jam($order->paid_at)</td>
                    <td data-l="Mulai" class="nowrap">{{ $order->queued_at?->isToday() ? '' : $order->queued_at?->translatedFormat('j M').', ' }}@jam($order->queued_at)</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
