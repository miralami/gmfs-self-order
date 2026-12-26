@extends('layouts.staf')

@section('title', 'Ringkasan')
@section('area', 'Pengelola')

@php($totals = $summary['totals'])

@section('isi')
    <div class="page-head">
        <div>
            <h1>Ringkasan</h1>
            <p><strong>{{ $period['label'] }}</strong></p>
        </div>
        <div class="row-wrap">
            @foreach (\App\Support\Period::presets() as $label => $range)
                @php($on = $range['dari'] === $period['from'] && $range['sampai'] === $period['to'])
                <a @class(['btn btn-ghost btn-sm', 'btn-on' => $on]) @if ($on) aria-current="true" @endif href="{{ route('pengelola.index', $range) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="stats">
        <div class="stat"><div class="label">Pesanan lunas</div><div class="value">{{ $paidCount }}</div><div class="small muted">{{ $cashCount }} tunai, {{ $paidCount - $cashCount }} QRIS</div></div>
        <div class="stat"><div class="label">Penjualan gerai</div><div class="value">@rupiah($totals['gross_amount'])</div><a class="small" href="{{ route('pengelola.bagi-hasil', ['dari' => $period['from'], 'sampai' => $period['to']]) }}">Lihat per gerai</a></div>
        <div class="stat stat-main"><div class="label">Bagian pengelola (20%)</div><div class="value">@rupiah($totals['platform_fee'])</div><div class="small">dari penjualan gerai</div></div>
        <div class="stat"><div class="label">Penjualan bar</div><div class="value">@rupiah($totals['exempt_gross_amount'])</div><div class="small muted">tanpa bagi hasil</div></div>
    </div>

    @if ($waitingCount + $unprocessedCount > 0)
        <div class="perlu">
            @if ($unprocessedCount > 0)
                <a class="perlu-baris perlu-segera" href="{{ route('pengelola.pesanan', ['status' => \App\Http\Controllers\Web\Pengelola\OrderHistoryController::WAITING_GERAI, 'dari' => \Illuminate\Support\Carbon::parse($unprocessedSince)->subDay()->toDateString(), 'sampai' => $period['to']]) }}"><span><strong>{{ $unprocessedCount }}</strong> pesanan sudah lunas, tetapi ada gerai yang belum mulai menyiapkan (sejak {{ \Illuminate\Support\Carbon::parse($unprocessedSince)->translatedFormat('j M') }})</span><span>Lihat ›</span></a>
            @endif
            @if ($waitingCount > 0)
                <a class="perlu-baris" href="{{ route('pengelola.pesanan', ['status' => 'unpaid', 'dari' => $period['to'], 'sampai' => $period['to']]) }}"><span><strong>{{ $waitingCount }}</strong> pesanan menunggu pembayaran</span><span>Lihat ›</span></a>
            @endif
        </div>
    @endif
    @if ($period['note'])
        <div class="alert alert-warn" role="status">! {{ $period['note'] }}</div>
    @endif

    <div class="row row-fold mt-lg">
        <h2>Pesanan terbaru</h2>
        <a href="{{ route('pengelola.pesanan') }}">Semua pesanan</a>
    </div>
    @if ($recent->isEmpty())
        <div class="empty">Belum ada pesanan.</div>
    @else
        <div class="card table-wrap">
            <table class="lipat">
                <thead><tr><th>Waktu</th><th>Kode</th><th>Meja</th><th class="col-lebar">Gerai</th><th>Pembayaran</th><th class="num">Total</th></tr></thead>
                <tbody>
                    @foreach ($recent as $checkout)
                        <tr>
                            <td data-l="Waktu" class="nowrap">{{ $checkout->created_at->translatedFormat('j M') }}, @jam($checkout->created_at)</td>
                            <td data-l="Kode" class="mono nowrap"><a href="{{ route('pengelola.pesanan.rincian', $checkout) }}">{{ $checkout->order_code }}</a></td>
                            <td data-l="Meja">{{ $checkout->table_number ?? '-' }}</td>
                            <td data-l="Gerai">{{ $checkout->tenantOrders->pluck('tenant.name')->join(', ') }}</td>
                            <td data-l="Pembayaran">@include('staf.partials.status-bayar', ['checkout' => $checkout])</td>
                            <td data-l="Total" class="num">@rupiah($checkout->total_amount)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="layout-menu mt-lg">
        <div>
            <h2>Menu terlaris @include('staf.partials.tambahan')</h2>
            @if ($topItems->isEmpty())
                <div class="empty">Belum ada penjualan pada periode ini.</div>
            @else
                <div class="card table-wrap">
                    <table class="lipat">
                        <thead><tr><th>Menu</th><th>Gerai</th><th class="num">Porsi</th><th class="num">Penjualan</th></tr></thead>
                        <tbody>
                            @foreach ($topItems as $item)
                                <tr><td data-l="Menu">{{ $item->product_name }}</td><td data-l="Gerai">{{ $item->tenant_name }}</td><td data-l="Porsi" class="num">{{ $item->sold }}</td><td data-l="Penjualan" class="num">@rupiah($item->revenue)</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div>
            <h2>Bahan habis atau menipis @include('staf.partials.tambahan')</h2>
            <div class="card">
                @if ($lowStock->isEmpty())
                    <p class="muted">Tidak ada bahan yang menipis.</p>
                @else
                    <ul class="items">
                        @foreach ($lowStock as $ingredient)
                            <li><strong>{{ $ingredient->name }}</strong> {{ $ingredient->stock === 0 ? 'habis' : 'tinggal '.number_format($ingredient->stock, 0, ',', '.').' '.$ingredient->unit }}<div class="small muted">{{ $ingredient->tenant?->name }}</div></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <p class="small muted">{{ ucfirst($activeTenants) }} aktif. Stok diisi oleh masing-masing gerai.</p>
        </div>
    </div>
@endsection
