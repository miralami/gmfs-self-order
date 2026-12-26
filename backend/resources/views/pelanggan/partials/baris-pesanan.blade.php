@php($open = $order->isUnpaid() && ! $order->hasExpired())
<a class="my-order" href="{{ route('pesanan.show', $order->reference) }}">
    <span>
        <strong class="mono">{{ $order->order_code }}</strong>
        <small>{{ $order->status === 'paid' ? 'Lunas' : ($open ? 'Menunggu pembayaran' : 'Tidak dilanjutkan') }}</small>
    </span>
    <span class="my-order-go">{{ $open ? 'Bayar' : 'Lihat' }} ›</span>
</a>
