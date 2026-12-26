{{-- Bon satu pesanan gerai yang perlu diproses. $items dikunci "checkout_id:tenant_id". Kode besarnya kode yang dipegang pelanggan. --}}
@php($minutes = (int) $order->paid_at?->diffInMinutes(now()))
<article class="order" data-key="{{ $order->public_code }}" data-pesanan-baru="{{ $order->public_code }}">
    <div class="order-top">
        <div>
            <div class="order-code">{{ $order->checkout?->order_code }}</div>
            <div class="small">Kode gerai {{ $order->public_code }}</div>
        </div>
        <div class="table-no"><small>Meja</small><b>{{ $order->checkout?->table_number ?? '-' }}</b></div>
    </div>

    <div class="order-body">
        <ul class="items items-lg">
            @foreach ($items->get($order->checkout_id.':'.$order->tenant_id, collect()) as $item)
                <li>
                    <span class="qty">{{ $item->quantity }}×</span><span>{{ $item->product_name }}
                    @if ($item->addons->isNotEmpty())
                        <strong class="item-addon">+ {{ $item->addons->pluck('addon_name')->join(', ') }}</strong>
                    @endif</span>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="order-foot">
        <span class="badge {{ $minutes >= 15 ? 'badge-err' : ($minutes >= 5 ? 'badge-wait' : 'badge-info') }}">{{ $minutes < 2 ? 'Baru masuk' : 'Menunggu '.$order->paid_at?->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE) }}</span>
        <form method="post" action="{{ route('gerai.proses', $order) }}">
            @csrf
            <button class="btn btn-lg" type="submit">Mulai siapkan</button>
        </form>
    </div>
</article>
