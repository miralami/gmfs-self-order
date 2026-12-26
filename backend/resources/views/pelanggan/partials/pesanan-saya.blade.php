{{-- Pesanan yang dibuat dari peramban ini, supaya status bayarnya mudah dibuka lagi. --}}
@if ($myOrders->isNotEmpty())
    <section class="my-orders" aria-label="Pesanan Anda">
        @foreach ($myOrders as $order)
            @php($open = $order->isUnpaid() && ! $order->hasExpired())
            <div class="row">
                <span>
                    <strong class="mono">{{ $order->order_code }}</strong>
                    <span class="badge {{ $order->status === 'paid' ? 'badge-ok' : ($open ? 'badge-wait' : 'badge-off') }}">{{ $order->status === 'paid' ? 'Lunas' : ($open ? 'Menunggu pembayaran' : 'Tidak dilanjutkan') }}</span>
                </span>
                <a href="{{ route('pesanan.show', $order->reference) }}">{{ $open ? 'Bayar sekarang' : 'Lihat pesanan' }}</a>
            </div>
        @endforeach
    </section>
@endif
