@extends('layouts.app')

@section('title', $tenant?->name ?? 'Gerai')
@section('area', 'Dasbor gerai')
@section('refresh', '20')

@section('content')
    <h1>{{ $tenant?->name }}</h1>
    @include('staf.partials.nav-gerai')
    <p class="muted">Hanya pesanan gerai ini yang sudah lunas. Halaman diperbarui otomatis setiap 20 detik.</p>

    <h2>Perlu diproses ({{ $toProcess->count() }})</h2>
    @if ($toProcess->isEmpty())
        <div class="card muted">Belum ada pesanan lunas yang menunggu diproses.</div>
    @else
        <div class="orders">
            @foreach ($toProcess as $order)
                @include('staf.partials.pesanan-gerai', ['order' => $order, 'action' => true])
            @endforeach
        </div>
    @endif

    <h2 style="margin-top:1.5rem">Dalam antrean persiapan</h2>
    @if ($queued->isEmpty())
        <div class="card muted">Belum ada.</div>
    @else
        <div class="orders">
            @foreach ($queued as $order)
                @include('staf.partials.pesanan-gerai', ['order' => $order, 'action' => false])
            @endforeach
        </div>
    @endif

    <h2 style="margin-top:1.5rem">Pendapatan gerai</h2>
    @include('staf.partials.periode', ['route' => 'gerai.index'])

    <div class="stats">
        <div class="stat"><div class="label">Pesanan lunas</div><div class="value">{{ $revenue['order_count'] }}</div></div>
        <div class="stat"><div class="label">Penjualan</div><div class="value">@rupiah($revenue['gross_amount'])</div></div>
        @if ($tenant?->revenue_share_applies)
            <div class="stat"><div class="label">Bagian gerai (80%)</div><div class="value">@rupiah($revenue['tenant_share'])</div></div>
            <div class="stat"><div class="label">Bagian pengelola (20%)</div><div class="value">@rupiah($revenue['platform_fee'])</div></div>
        @else
            <div class="stat"><div class="label">Bagi hasil</div><div class="value small">Tidak berlaku (dikelola pengelola)</div></div>
        @endif
    </div>
    <p class="small muted" style="margin-top:.5rem">Periode {{ $period['label'] }}. Dihitung dari pesanan yang sudah lunas; penyaluran dana tetap dilakukan pengelola di luar sistem.</p>
@endsection
