{{-- Kartu satu pesanan gerai. $items dikunci "checkout_id:tenant_id". --}}
<div class="card order">
    <div class="row">
        <div>
            <div class="order-code mono">{{ $order->public_code }}</div>
            <div class="small muted">
                Lunas @jam($order->paid_at)
                @if ($order->queued_at)
                    · diproses @jam($order->queued_at)
                @endif
            </div>
        </div>
        <div class="table-no"><small>MEJA</small><b>{{ $order->checkout?->table_number ?? '-' }}</b></div>
    </div>

    <ul class="items">
        @foreach ($items->get($order->checkout_id.':'.$order->tenant_id, collect()) as $item)
            <li>
                <strong>{{ $item->quantity }}×</strong> {{ $item->product_name }}
                @if ($item->addons->isNotEmpty())
                    <div class="small"><strong>+ {{ $item->addons->pluck('addon_name')->join(', ') }}</strong></div>
                @endif
            </li>
        @endforeach
    </ul>

    <div class="row">
        <span class="muted">@rupiah($order->total_amount)</span>
        @if ($action)
            <form method="post" action="{{ route('gerai.proses', $order) }}">
                @csrf
                <button class="btn" type="submit">Masukkan ke antrean</button>
            </form>
        @else
            <span class="badge badge-info">Dalam antrean</span>
        @endif
    </div>
</div>
