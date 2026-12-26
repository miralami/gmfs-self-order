@extends('layouts.staf')

@section('title', ($toProcess->isNotEmpty() ? '('.$toProcess->count().') ' : '').($tenant?->name ?? 'Gerai'))
@section('area', 'Penyewa gerai')
@section('refresh', '10')

@section('topbar')
    @include('staf.partials.bunyi')
@endsection

@section('isi')
    <div class="page-head">
        <div>
            <h1>{{ $tenant?->name }}</h1>
            <p class="muted">Hanya pesanan yang sudah lunas, yang lebih dulu dibayar di depan.</p>
        </div>
        <span class="small muted">Diperbarui @jam(now())</span>
    </div>

    <h2>Perlu diproses ({{ $toProcess->count() }})</h2>
    @if ($toProcess->isEmpty())
        <div class="empty">Belum ada pesanan lunas yang menunggu. Pesanan baru muncul di sini begitu pembayarannya diterima.</div>
    @else
        <div class="orders">
            @foreach ($toProcess as $order)
                @include('staf.partials.pesanan-gerai')
            @endforeach
        </div>
    @endif

    <h2 class="mt-lg">Dalam antrean persiapan hari ini ({{ $queuedToday->count() }})</h2>
    @if ($queuedToday->isEmpty())
        <div class="empty">Belum ada pesanan yang disiapkan hari ini.</div>
    @else
        @include('staf.partials.antrean', ['orders' => $queuedToday])
    @endif
    @if ($queuedEarlier->isNotEmpty())
        <details class="inline-form" id="antrean-lalu">
            <summary>Hari sebelumnya ({{ $queuedEarlier->count() }} terakhir)</summary>
            @include('staf.partials.antrean', ['orders' => $queuedEarlier])
        </details>
    @endif

    <section class="mt-lg">
        <div class="row row-fold">
            <h2>Pendapatan minggu ini</h2>
            <a href="{{ route('gerai.pendapatan') }}">Rincian per pesanan</a>
        </div>
        <div class="stats">
            <div class="stat"><div class="label">Penjualan</div><div class="value">@rupiah($revenue['gross_amount'])</div><div class="small muted">{{ $revenue['order_count'] }} pesanan lunas</div></div>
            @if ($tenant?->revenue_share_applies)
                <div class="stat"><div class="label">Bagian pengelola (20%)</div><div class="value">@rupiah($revenue['platform_fee'])</div></div>
                <div class="stat stat-main"><div class="label">Bagian gerai (80%)</div><div class="value">@rupiah($revenue['tenant_share'])</div></div>
            @else
                <div class="stat"><div class="label">Bagi hasil</div><div class="value-text">Tidak berlaku, bar milik pengelola</div></div>
            @endif
        </div>
    </section>
@endsection
