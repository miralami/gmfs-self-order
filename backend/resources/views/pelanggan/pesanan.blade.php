@php
    use App\Support\OrderStatus;

    $windowOpen = $checkout->isUnpaid() && ! $checkout->hasExpired();
    $allQueued = $checkout->tenantOrders->every(fn ($order) => $order->status === 'queued');
    $isPaid = $checkout->status === 'paid';
    $isDead = ! $windowOpen && ! $isPaid;
    $qrReady = $attempt && $attempt->gateway === 'midtrans' && $attempt->status === 'pending';
@endphp

@extends('layouts.app')

@section('title', 'Pesanan '.$checkout->order_code)
@section('main-class', 'wrap-narrow')
@section('body-class', 'kios')

@if ($windowOpen || ($checkout->status === 'paid' && ! $allQueued))
    @section('refresh', $windowOpen ? '10' : '20')
@endif

@section('topbar')
    @if ($checkout->table_number)
        <span class="pill pill-plain">Meja {{ $checkout->table_number }}</span>
    @endif
@endsection

@php($title = match (true) {
    $isPaid => $allQueued ? 'Sedang disiapkan gerai' : 'Pesanan sudah diteruskan',
    $isDead => 'Pesanan tidak dilanjutkan',
    $checkout->isCash() => 'Bayar di kasir',
    $qrReady => 'Pindai untuk membayar',
    default => 'QRIS sedang tidak bisa dipakai',
})

@section('content')
    <div class="order-head">
        <div>
            <h1>{{ $title }}</h1>
            {{-- Kode besar sudah ada di kotak kuning kalau dibayar tunai. --}}
            @unless ($windowOpen && $checkout->isCash())
                <div>Kode pesanan <strong class="mono">{{ $checkout->order_code }}</strong></div>
            @endunless
        </div>
        @if ($isPaid)
            <span class="stamp" data-stamp>LUNAS</span>
        @endif
    </div>

    <ol class="track" aria-label="Kemajuan pesanan">
        <li class="done"><strong>✓ Dipesan</strong>@jam($checkout->created_at)</li>
        @if ($isPaid)
            <li class="done"><strong>✓ Dibayar</strong>@jam($checkout->paid_at)</li>
            <li class="{{ $allQueued ? 'done' : 'now' }}"><strong>{{ $allQueued ? '✓ ' : '' }}Di gerai</strong>{{ $allQueued ? 'Semua disiapkan' : 'Sudah diteruskan' }}</li>
        @elseif ($windowOpen)
            <li class="now" aria-current="step"><strong>Bayar</strong>sebelum @jam($checkout->expires_at)</li>
            <li><strong>Di gerai</strong>Setelah lunas</li>
        @else
            <li class="stop"><strong>✕ Tidak dibayar</strong>Batas @jam($checkout->expires_at)</li>
            <li><strong>Di gerai</strong>Tidak diteruskan</li>
        @endif
    </ol>

    {{-- Menunggu pembayaran tunai --}}
    @if ($windowOpen && $checkout->isCash())
        <div class="code-box">
            <div>Tunjukkan kode ini ke kasir</div>
            <div class="code">{{ $checkout->order_code }}</div>
            <div class="big">@rupiah($checkout->total_amount)</div>
        </div>
        <p class="mt">Setelah kasir menerima uangnya, halaman ini berubah menjadi lunas dan pesanan diteruskan ke gerai.</p>
    @endif

    {{-- Menunggu pembayaran QRIS --}}
    @if ($windowOpen && ! $checkout->isCash() && $qrReady)
        <div class="card center">
            <div class="big">@rupiah($checkout->total_amount)</div>
            @if ($attempt->qr_image_url)
                <img class="qr" src="{{ url('/api/v1/checkouts/'.$checkout->reference.'/qris') }}" width="280" height="280" alt="Kode QRIS untuk pesanan {{ $checkout->order_code }}">
            @elseif ($attempt->qr_string)
                <p class="muted mt">Gambar QR tidak tersedia. Data QRIS:</p>
                <p class="small anywhere">{{ $attempt->qr_string }}</p>
            @endif
            <p class="muted">Buka aplikasi bank atau dompet digital, lalu pindai. Berlaku sampai @jam($attempt->expires_at ?? $checkout->expires_at).</p>
            <form method="post" action="{{ route('pesanan.cek-status', $checkout->reference) }}">
                @csrf
                <button class="btn btn-soft" type="submit">Saya sudah bayar, cek status</button>
            </form>
        </div>
    @endif

    {{-- QR gagal dibuat: pesanan yang sama bisa dibayar tunai (fitur tambahan DM-24). Alasan teknisnya di log. --}}
    @if ($windowOpen && ! $checkout->isCash() && ! $qrReady)
        <div class="card">
            <p>Pesanan Anda tetap tersimpan. Total <strong class="nowrap">@rupiah($checkout->total_amount)</strong>, bisa dibayar tunai di kasir.</p>
            <form method="post" action="{{ route('pesanan.tunai', $checkout->reference) }}">
                @csrf
                <button class="btn btn-block btn-xl" type="submit">Bayar tunai di kasir</button>
            </form>
            <form method="post" action="{{ route('pesanan.qr-baru', $checkout->reference) }}" class="mt">
                @csrf
                <button class="btn btn-ghost btn-block" type="submit">Coba QRIS lagi</button>
            </form>
        </div>
    @endif

    {{-- Batas waktu habis atau dibatalkan --}}
    @if ($isDead)
        <div class="card">
            <p>Batas waktu pembayaran sudah habis, jadi pesanan ini tidak diteruskan ke gerai.</p>
            <a class="btn" href="{{ route('menu') }}">Pesan lagi</a>
        </div>
    @endif

    @if ($isPaid)
        <p>Pesanan sudah diteruskan ke setiap gerai beserta nomor meja Anda. Kecepatan tiap gerai berbeda, dan makanan diantar ke <strong>meja {{ $checkout->table_number ?? '-' }}</strong>.</p>
    @endif

    {{-- Layar yang dipakai bergantian: kosongkan sebelum ditinggal (fitur tambahan DM-21). --}}
    @if ($shared)
        <form method="post" action="{{ route('selesai') }}" class="card mt" data-key="selesai">
            @csrf
            <p>{{ $windowOpen ? 'Sudah mencatat kode pesanannya? ' : '' }}Layar ini dipakai bergantian.</p>
            <button class="btn btn-block btn-xl btn-on" type="submit">Selesai, untuk pelanggan berikutnya</button>
        </form>
    @endif

    {{-- Satu bon sebelum lunas; setelah lunas menjadi satu lembar per gerai, seperti pesanannya. --}}
    @if ($isPaid)
        <div class="row pair">
            <h2 class="mb-0">{{ $checkout->tenantOrders->count() > 1 ? $checkout->tenantOrders->count().' pesanan diteruskan' : 'Pesanan diteruskan' }}</h2>
            <strong>Total @rupiah($checkout->total_amount)</strong>
        </div>
        @foreach ($checkout->tenantOrders as $order)
            <div class="bon" data-key="slip-{{ $order->id }}">
                <div class="bon-kertas">
                    @include('pelanggan.partials.pesanan-gerai')
                </div>
            </div>
        @endforeach
    @else
        <div class="bon">
            <div class="bon-kertas">
                <div class="bon-head">
                    <h2>Rincian per gerai</h2>
                    <strong>Meja {{ $checkout->table_number ?? '-' }}</strong>
                </div>
                @foreach ($checkout->tenantOrders as $order)
                    <div class="cart-group" data-key="slip-{{ $order->id }}">
                        @include('pelanggan.partials.pesanan-gerai')
                    </div>
                @endforeach
                <div class="total-row"><span>Total</span><span>@rupiah($checkout->total_amount)</span></div>
            </div>
        </div>
    @endif

    @unless ($isDead)
        <a class="btn btn-ghost btn-block" href="{{ route('menu') }}" data-key="lagi">Pesan menu lain</a>
    @endunless

    @if ($windowOpen || ($isPaid && ! $allQueued))
        <p class="small muted center mt">Halaman ini diperbarui sendiri. Terakhir @jam(now()).</p>
    @endif
@endsection
