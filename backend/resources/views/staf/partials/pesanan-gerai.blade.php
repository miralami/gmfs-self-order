{{-- Bon satu pesanan gerai yang perlu diproses. $items dikunci "checkout_id:tenant_id". --}}
<article class="order" data-key="{{ $order->public_code }}">
    <div class="order-top">
        <div>
            <div class="order-code">{{ $order->public_code }}</div>
            <div class="small">✓ Lunas @jam($order->paid_at)<br><span class="since">Menunggu {{ $order->paid_at?->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE) }}</span></div>
        </div>
        <div class="table-no"><small>Meja</small><b>{{ $order->checkout?->table_number ?? '-' }}</b></div>
    </div>

    <div class="order-body">
        <ul class="items items-lg">
            @foreach ($items->get($order->checkout_id.':'.$order->tenant_id, collect()) as $item)
                <li>
                    <span class="qty">{{ $item->quantity }}×</span>{{ $item->product_name }}
                    @if ($item->addons->isNotEmpty())
                        <div class="small"><strong>+ {{ $item->addons->pluck('addon_name')->join(', ') }}</strong></div>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>

    <div class="order-foot">
        <span>@rupiah($order->total_amount)</span>
        @if ($action)
            <form method="post" action="{{ route('gerai.proses', $order) }}">
                @csrf
                <button class="btn" type="submit">Mulai siapkan</button>
            </form>
        @endif
    </div>
</article>
