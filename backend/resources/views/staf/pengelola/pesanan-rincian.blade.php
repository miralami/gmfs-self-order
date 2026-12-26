@extends('layouts.staf')

@section('title', 'Pesanan '.$checkout->order_code)
@section('area', 'Pengelola')

@section('isi')
    <a href="{{ route('pengelola.pesanan') }}">‹ Kembali ke riwayat pesanan</a>
    <div class="page-head mt">
        <div>
            <h1>{{ $checkout->order_code }}</h1>
            <p>Meja {{ $checkout->table_number ?? '-' }}, dipesan {{ $checkout->created_at->translatedFormat('j M Y') }}, @jam($checkout->created_at)</p>
        </div>
        <div>@include('staf.partials.status-bayar')</div>
    </div>

    @foreach ($checkout->tenantOrders as $order)
        <div class="card">
            <div class="row row-fold">
                <h2 class="mb-0">{{ $order->tenant?->name }}</h2>
                <span class="small muted">Kode gerai {{ $order->public_code }} · {{ \App\Support\OrderStatus::tenantOrder($order->status) }}</span>
            </div>
            <table class="lipat">
                <thead><tr><th class="col-lebar">Menu</th><th class="num">Harga</th><th class="num">Jumlah</th><th class="num">Penjualan</th></tr></thead>
                <tbody>
                    @foreach ($checkout->items->where('tenant_id', $order->tenant_id) as $item)
                        <tr>
                            <td data-l="Menu">{{ $item->product_name }}@if ($item->addons->isNotEmpty())<div class="small muted">+ {{ $item->addons->map(fn ($addon) => $addon->addon_name.' '.\App\Support\Rupiah::format($addon->price))->join(', ') }}</div>@endif</td>
                            <td data-l="Harga" class="num">@rupiah($item->unit_price + $item->addons_amount)</td>
                            <td data-l="Jumlah" class="num">{{ $item->quantity }}</td>
                            <td data-l="Penjualan" class="num">@rupiah($item->line_total)</td>
                        </tr>
                    @endforeach
                    <tr class="row-total"><td colspan="3">Penjualan {{ $order->tenant?->name }}</td><td data-l="Penjualan" class="num">@rupiah($order->total_amount)</td></tr>
                </tbody>
            </table>
            @if ($order->paid_at !== null)
                <p>{{ $order->platform_fee_amount > 0 ? 'Hak gerai (80%)' : 'Tanpa bagi hasil, seluruhnya' }} <strong>@rupiah($order->tenant_share_amount)</strong>@if ($order->platform_fee_amount > 0), bagian pengelola (20%) <strong>@rupiah($order->platform_fee_amount)</strong>@endif.</p>
            @endif
        </div>
    @endforeach

    <div class="card">
        <div class="total-row"><span>Total</span><span>@rupiah($checkout->total_amount)</span></div>
        <h2 class="mt">Pembayaran</h2>
        <ul class="items">
            @forelse ($checkout->paymentAttempts as $attempt)
                <li>
                    {{ $attempt->gateway === 'cash' ? 'Tunai' : 'QRIS' }}:
                    @if ($attempt->settled_at) diterima {{ $attempt->settled_at->translatedFormat('j M Y') }}, @jam($attempt->settled_at){{ $attempt->confirmedBy ? ' oleh '.$attempt->confirmedBy->name : '' }}
                    @elseif ($attempt->status === 'pending') menunggu dibayar
                    @else tidak dibayar
                    @endif
                </li>
            @empty
                <li>Kode QRIS belum pernah dibuat.</li>
            @endforelse
        </ul>
    </div>
@endsection
