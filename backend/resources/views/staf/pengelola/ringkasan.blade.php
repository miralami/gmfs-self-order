@extends('layouts.app')

@section('title', 'Ringkasan')
@section('area', 'Dasbor pengelola')

@section('content')
    @include('staf.partials.nav-pengelola')
    <div class="row" style="flex-wrap:wrap">
        <h1 style="margin:0">Ringkasan · {{ $period['label'] }}</h1>
        <div class="row-wrap">
            @foreach (\App\Support\Period::presets() as $label => $range)
                <a class="btn btn-ghost btn-sm" href="{{ route('pengelola.index', $range) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    @php($totals = $summary['totals'])
    <div class="stats" style="margin:1rem 0">
        <div class="stat"><div class="label">Pesanan lunas</div><div class="value">{{ $paidCount }}</div><div class="small muted">{{ $cashCount }} tunai · {{ $paidCount - $cashCount }} QRIS</div></div>
        <div class="stat"><div class="label">Penjualan (gerai + bar)</div><div class="value">@rupiah($totals['gross_amount'] + $totals['exempt_gross_amount'])</div></div>
        <div class="stat"><div class="label">Bagian pengelola (20%)</div><div class="value">@rupiah($totals['platform_fee'])</div></div>
        <div class="stat"><div class="label">Menunggu pembayaran sekarang</div><div class="value">{{ $waitingCount }}</div></div>
        <div class="stat"><div class="label">Gerai aktif</div><div class="value">{{ $activeTenants }}</div></div>
    </div>

    <div class="layout-menu">
        <div class="card">
            <h2>Menu terlaris</h2>
            <p class="small muted">Jumlah porsi terjual dari pesanan lunas pada periode ini.</p>
            @if ($topItems->isEmpty())
                <p class="muted">Belum ada penjualan.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Menu</th><th>Gerai</th><th class="num">Porsi</th><th class="num">Penjualan</th></tr></thead>
                        <tbody>
                            @foreach ($topItems as $item)
                                <tr><td>{{ $item->product_name }}</td><td>{{ $item->tenant_name }}</td><td class="num">{{ $item->sold }}</td><td class="num">@rupiah($item->revenue)</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="small"><a href="{{ route('pengelola.bagi-hasil', ['dari' => $period['from'], 'sampai' => $period['to']]) }}">Lihat bagi hasil per gerai ›</a></p>
        </div>

        <div class="card">
            <h2>Bahan menipis</h2>
            @if ($lowStock->isEmpty())
                <p class="muted">Tidak ada bahan yang menipis.</p>
            @else
                <ul class="items">
                    @foreach ($lowStock as $ingredient)
                        <li><strong>{{ $ingredient->tenant?->name }}</strong>: {{ $ingredient->name }} tinggal {{ number_format($ingredient->stock, 0, ',', '.') }} {{ $ingredient->unit }}</li>
                    @endforeach
                </ul>
                <p class="small muted">Stok diisi oleh masing-masing gerai.</p>
            @endif
        </div>
    </div>
@endsection
