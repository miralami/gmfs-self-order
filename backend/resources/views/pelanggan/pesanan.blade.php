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

@if ($windowOpen || ($checkout->status === 'paid' && ! $allQueued))
    @section('refresh', $windowOpen ? '10' : '20')
@endif

@section('topbar')
    @if ($checkout->table_number)
        <span class="pill">Meja {{ $checkout->table_number }}</span>
    @endif
@endsection

@section('content')
    <div class="order-head">
        <div>
            <div class="muted">Kode pesanan</div>
            <h1 class="order-code">{{ $checkout->order_code }}</h1>
        </div>
        @if ($isPaid)
            <span class="stamp" data-stamp>LUNAS</span>
        @else
            <span class="badge {{ $windowOpen ? 'badge-wait' : 'badge-off' }}">{{ $windowOpen ? OrderStatus::checkout($checkout->status) : 'Waktu bayar habis' }}</span>
        @endif
    </div>

    <ol class="track" aria-label="Kemajuan pesanan">
        <li class="done"><strong>✓ Dipesan</strong>@jam($checkout->created_at)</li>
        @if ($isPaid)
            <li class="done"><strong>✓ Dibayar</strong>@jam($checkout->paid_at)</li>
            <li class="{{ $allQueued ? 'done' : 'now' }}"><strong>{{ $allQueued ? '✓ ' : '' }}Di gerai</strong>{{ $allQueued ? 'Semua disiapkan' : 'Sudah diteruskan' }}</li>
        @elseif ($windowOpen)
            <li class="now" aria-current="step"><strong>Dibayar</strong>Sebelum @jam($checkout->expires_at)</li>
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
        <p class="mt">Bayar tunai di kasir GMFS. Begitu kasir mengonfirmasi, halaman ini berubah menjadi lunas dan pesanan diteruskan ke gerai.</p>
    @endif

    {{-- Menunggu pembayaran QRIS --}}
    @if ($windowOpen && ! $checkout->isCash())
        <div class="card center">
            <h2>Pindai untuk membayar</h2>
            <div class="big">@rupiah($checkout->total_amount)</div>

            @if ($qrReady && $attempt->qr_image_url)
                <img class="qr" src="{{ url('/api/v1/checkouts/'.$checkout->reference.'/qris') }}" width="280" height="280" alt="Kode QRIS untuk pesanan {{ $checkout->order_code }}">
                <p class="muted">Berlaku sampai pukul @jam($attempt->expires_at ?? $checkout->expires_at). Status diperiksa ulang setiap 10 detik.</p>
            @elseif ($qrReady && $attempt->qr_string)
                <p class="muted mt">Gambar QR tidak tersedia. Data QRIS:</p>
                <p class="small anywhere">{{ $attempt->qr_string }}</p>
            @else
                <div class="alert alert-warn mt">QR belum tersedia.</div>
                @if (! $gatewayConfigured && app()->environment('local'))
                    <p class="small muted">
                        Kunci Midtrans <em>sandbox</em> belum diisi di <code>backend/.env</code>. Untuk demo luring, jalankan:<br>
                        <code>php artisan payments:demo-charge {{ $checkout->reference }}</code><br>
                        <code>php artisan payments:simulate {{ $checkout->reference }}</code>
                    </p>
                @endif
            @endif

            <div class="row-wrap row-center">
                <form method="post" action="{{ route('pesanan.cek-status', $checkout->reference) }}" class="inline">
                    @csrf
                    <button class="btn" type="submit">Saya sudah bayar, cek status</button>
                </form>
                @unless ($qrReady)
                    <form method="post" action="{{ route('pesanan.qr-baru', $checkout->reference) }}" class="inline">
                        @csrf
                        <button class="btn btn-ghost" type="submit">Buat QR baru</button>
                    </form>
                @endunless
            </div>
        </div>
    @endif

    {{-- Batas waktu habis atau dibatalkan --}}
    @if ($isDead)
        <div class="card">
            <h2>Pesanan tidak dilanjutkan</h2>
            <p>Batas waktu pembayaran sudah habis, jadi pesanan ini tidak diteruskan ke gerai.</p>
            <a class="btn" href="{{ route('menu') }}">Pesan lagi</a>
        </div>
    @endif

    @if ($isPaid)
        <p>Pesanan sudah diteruskan ke setiap gerai beserta nomor meja Anda. Kecepatan tiap gerai berbeda, dan makanan diantar ke <strong>meja {{ $checkout->table_number ?? '-' }}</strong>.</p>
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

    <a class="btn btn-ghost btn-block" href="{{ route('menu') }}" data-key="lagi">Pesan menu lain</a>
@endsection
