@extends('layouts.staf')

@section('title', ($toProcess->isNotEmpty() ? '('.$toProcess->count().') ' : '').($tenant?->name ?? 'Gerai'))
@section('area', 'Penyewa gerai')
@section('refresh', '20')

@section('isi')
    <div class="page-head">
        <div>
            <h1>{{ $tenant?->name }}</h1>
            <p class="muted">Hanya pesanan gerai ini yang sudah lunas, urut dari yang dibayar lebih dulu.</p>
        </div>
        <span class="small muted">Diperbarui @jam(now()), otomatis tiap 20 detik</span>
    </div>

    <h2>Perlu diproses ({{ $toProcess->count() }})</h2>
    @if ($toProcess->isEmpty())
        <div class="empty">Belum ada pesanan lunas yang menunggu. Pesanan baru muncul di sini begitu pembayarannya diterima.</div>
    @else
        <div class="orders">
            @foreach ($toProcess as $order)
                @include('staf.partials.pesanan-gerai', ['order' => $order, 'action' => true])
            @endforeach
        </div>
    @endif

    <h2 class="mt-lg">Dalam antrean persiapan</h2>
    @if ($queued->isEmpty())
        <div class="empty">Belum ada pesanan yang disiapkan.</div>
    @else
        <div class="card table-wrap">
            <table class="lipat">
                <thead><tr><th>Meja</th><th>Kode</th><th>Pesanan</th><th>Lunas</th><th>Diproses</th></tr></thead>
                <tbody>
                    @foreach ($queued as $order)
                        <tr>
                            <td data-l="Meja"><strong>{{ $order->checkout?->table_number ?? '-' }}</strong></td>
                            <td data-l="Kode" class="mono nowrap">{{ $order->public_code }}</td>
                            <td data-l="Pesanan">
                                @foreach ($items->get($order->checkout_id.':'.$order->tenant_id, collect()) as $item)
                                    <div>{{ $item->quantity }}× {{ $item->product_name }}@if ($item->addons->isNotEmpty()) (+ {{ $item->addons->pluck('addon_name')->join(', ') }})@endif</div>
                                @endforeach
                            </td>
                            <td data-l="Lunas" class="nowrap">{{ $order->paid_at?->isToday() ? '' : $order->paid_at?->translatedFormat('j M').', ' }}@jam($order->paid_at)</td>
                            <td data-l="Diproses" class="nowrap">{{ $order->queued_at?->isToday() ? '' : $order->queued_at?->translatedFormat('j M').', ' }}@jam($order->queued_at)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <section id="pendapatan" class="mt-lg">
        <h2>Pendapatan gerai</h2>
        <p class="muted">Periode {{ $period['label'] }}, dari pesanan yang sudah lunas.</p>

        <div class="stats">
            <div class="stat"><div class="label">Pesanan lunas</div><div class="value">{{ $revenue['order_count'] }}</div></div>
            <div class="stat"><div class="label">Penjualan</div><div class="value">@rupiah($revenue['gross_amount'])</div></div>
            @if ($tenant?->revenue_share_applies)
                <div class="stat"><div class="label">Bagian pengelola (20%)</div><div class="value">@rupiah($revenue['platform_fee'])</div></div>
                <div class="stat stat-main"><div class="label">Bagian gerai (80%)</div><div class="value">@rupiah($revenue['tenant_share'])</div></div>
            @else
                <div class="stat"><div class="label">Bagi hasil</div><div class="value-text">Tidak berlaku, bar milik pengelola</div></div>
            @endif
        </div>

        @include('staf.partials.periode', ['route' => 'gerai.index', 'anchor' => '#pendapatan'])
        <p class="small muted">Penyaluran dana ke rekening gerai tetap dilakukan pengelola di luar sistem.</p>
    </section>
@endsection
