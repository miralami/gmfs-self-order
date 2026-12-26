{{-- Pesanan yang dibuat dari peramban ini, supaya status bayarnya mudah dibuka lagi. Yang terbaru satu baris, sisanya dilipat. --}}
@if ($myOrders->isNotEmpty())
    <section class="my-orders" aria-label="Pesanan Anda">
        @include('pelanggan.partials.baris-pesanan', ['order' => $myOrders->first()])
        @if ($myOrders->count() > 1)
            <details>
                <summary>{{ $myOrders->count() - 1 }} pesanan lain</summary>
                @foreach ($myOrders->skip(1) as $order)
                    @include('pelanggan.partials.baris-pesanan')
                @endforeach
            </details>
        @endif
    </section>
@endif
