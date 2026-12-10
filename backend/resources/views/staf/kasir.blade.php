@extends('layouts.app')

@section('title', 'Kasir')
@section('area', 'Kasir')
@section('refresh', '20')

@section('content')
    <div class="row" style="flex-wrap:wrap">
        <div>
            <h1>Pembayaran tunai</h1>
            <p class="muted">Cari kode pesanan yang ditunjukkan pelanggan, terima uangnya, lalu konfirmasi. Pesanan baru diteruskan ke gerai setelah dikonfirmasi.</p>
        </div>
        <form method="get" action="{{ route('kasir.index') }}" class="row" style="min-width:min(100%,360px)">
            <input type="search" name="cari" value="{{ $search }}" placeholder="Kode pesanan atau nomor meja" aria-label="Cari pesanan">
            <button class="btn" type="submit">Cari</button>
        </form>
    </div>

    @if ($search !== '')
        <p class="small">Hasil untuk "<strong>{{ $search }}</strong>". <a href="{{ route('kasir.index') }}">Tampilkan semua</a></p>
    @endif

    @if ($waiting->isEmpty())
        <div class="card muted">Belum ada pesanan tunai yang menunggu pembayaran.</div>
    @else
        <div class="orders">
            @foreach ($waiting as $checkout)
                <div class="card order">
                    <div class="row">
                        <div>
                            <div class="order-code mono">{{ $checkout->order_code }}</div>
                            <div class="small muted">Dipesan @jam($checkout->created_at) · batas @jam($checkout->expires_at)</div>
                        </div>
                        <div class="table-no"><small>MEJA</small><b>{{ $checkout->table_number ?? '-' }}</b></div>
                    </div>

                    @foreach ($checkout->items->groupBy('tenant_id') as $tenantId => $items)
                        <div class="small">
                            <strong>{{ $checkout->tenantOrders->firstWhere('tenant_id', $tenantId)?->tenant?->name }}</strong>:
                            {{ $items->map(fn ($item) => $item->quantity.'× '.$item->product_name.($item->addons->isNotEmpty() ? ' (+ '.$item->addons->pluck('addon_name')->join(', ').')' : ''))->join(', ') }}
                        </div>
                    @endforeach

                    <div class="row">
                        <span class="big">@rupiah($checkout->total_amount)</span>
                        <form method="post" action="{{ route('kasir.konfirmasi', $checkout->reference) }}"
                              data-confirm="Terima {{ \App\Support\Rupiah::format($checkout->total_amount) }} tunai untuk {{ $checkout->order_code }}?">
                            @csrf
                            <button class="btn btn-accent" type="submit">Konfirmasi lunas</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card" style="margin-top:1.25rem">
        <h2>Baru dikonfirmasi</h2>
        @if ($confirmed->isEmpty())
            <p class="muted">Belum ada.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Kode</th><th>Meja</th><th class="num">Jumlah</th><th>Waktu</th><th>Kasir</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($confirmed as $attempt)
                            <tr>
                                <td class="mono">{{ $attempt->checkout?->order_code }}</td>
                                <td>{{ $attempt->checkout?->table_number }}</td>
                                <td class="num">@rupiah($attempt->amount)</td>
                                <td>@jam($attempt->settled_at)</td>
                                <td>{{ $attempt->confirmedBy?->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
