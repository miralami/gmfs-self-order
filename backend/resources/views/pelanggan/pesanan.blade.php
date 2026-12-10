@php
    use App\Support\OrderStatus;

    $windowOpen = $checkout->isUnpaid() && ! $checkout->hasExpired();
    $allQueued = $checkout->tenantOrders->every(fn ($order) => $order->status === 'queued');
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
    <div class="row" style="margin-bottom:.75rem">
        <div>
            <div class="small muted">Kode pesanan</div>
            <div class="order-code mono">{{ $checkout->order_code }}</div>
        </div>
        <span class="badge {{ $checkout->status === 'paid' ? 'badge-ok' : ($windowOpen ? 'badge-wait' : 'badge-off') }}">
            {{ $checkout->status === 'paid' ? '✓' : ($windowOpen ? '⏳' : '✕') }}
            {{ $windowOpen || $checkout->status !== 'unpaid' ? OrderStatus::checkout($checkout->status) : 'Waktu bayar habis' }}
        </span>
    </div>

    {{-- Menunggu pembayaran tunai --}}
    @if ($windowOpen && $checkout->isCash())
        <div class="card stack">
            <div class="code-box">
                <div class="small muted">Tunjukkan kode ini ke kasir</div>
                <div class="code mono">{{ $checkout->order_code }}</div>
                <div class="big">@rupiah($checkout->total_amount)</div>
                <div class="small muted">Bayar sebelum pukul @jam($checkout->expires_at)</div>
            </div>
            <ol class="steps">
                <li>Datang ke kasir GMFS dan sebutkan kode di atas.</li>
                <li>Bayar tunai sebesar total pesanan.</li>
                <li>Setelah kasir mengonfirmasi, halaman ini berubah menjadi lunas dan pesanan diteruskan ke gerai.</li>
            </ol>
        </div>
    @endif

    {{-- Menunggu pembayaran QRIS --}}
    @if ($windowOpen && ! $checkout->isCash())
        <div class="card stack" style="text-align:center">
            <h2>Pindai untuk membayar</h2>
            <div class="big">@rupiah($checkout->total_amount)</div>

            @if ($qrReady && $attempt->qr_image_url)
                <img class="qr" src="{{ url('/api/v1/checkouts/'.$checkout->reference.'/qris') }}" alt="Kode QRIS untuk pesanan {{ $checkout->order_code }}">
                <p class="small muted">Berlaku sampai pukul @jam($attempt->expires_at ?? $checkout->expires_at). Halaman ini memeriksa ulang setiap 10 detik.</p>
            @elseif ($qrReady && $attempt->qr_string)
                <p class="small muted">Gambar QR tidak tersedia. Data QRIS:</p>
                <p class="mono small" style="word-break:break-all">{{ $attempt->qr_string }}</p>
            @else
                <div class="alert alert-warn">QR belum tersedia.</div>
                @if (! $gatewayConfigured && app()->environment('local'))
                    <p class="small muted" style="text-align:left">
                        Kunci Midtrans sandbox belum diisi di <code>backend/.env</code>. Untuk demo luring, jalankan:<br>
                        <code>php artisan payments:demo-charge {{ $checkout->reference }}</code><br>
                        <code>php artisan payments:simulate {{ $checkout->reference }}</code>
                    </p>
                @endif
            @endif

            <div class="row-wrap" style="justify-content:center">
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
    @if (! $windowOpen && $checkout->status !== 'paid')
        <div class="card stack">
            <h2>Pesanan tidak dilanjutkan</h2>
            <p>Batas waktu pembayaran sudah habis, jadi pesanan ini tidak diteruskan ke gerai. Tidak ada dana yang ditarik.</p>
            <a class="btn" href="{{ route('menu') }}">Pesan lagi</a>
        </div>
    @endif

    {{-- Sudah lunas: pesanan per gerai --}}
    @if ($checkout->status === 'paid')
        <div class="alert alert-ok">✓ Pembayaran diterima pukul @jam($checkout->paid_at). Pesanan sudah diteruskan ke setiap gerai beserta nomor meja Anda.</div>
        <p class="small muted">Setiap gerai menyiapkan pesanan dengan kecepatan berbeda, dan makanan diantar oleh gerai ke meja Anda.</p>
    @endif

    <div class="card">
        <h2>Rincian per gerai</h2>
        @foreach ($checkout->tenantOrders as $order)
            <div class="cart-group">
                <div class="row">
                    <h3>{{ $order->tenant?->name }}</h3>
                    <span class="badge {{ match ($order->status) { 'queued' => 'badge-info', 'paid' => 'badge-ok', 'unpaid' => 'badge-wait', default => 'badge-off' } }}">
                        {{ OrderStatus::tenantOrder($order->status) }}
                    </span>
                </div>
                <ul class="items">
                    @foreach ($itemsByTenant->get($order->tenant_id, collect()) as $item)
                        <li>
                            {{ $item->quantity }} × {{ $item->product_name }} <span class="muted">(@rupiah($item->line_total))</span>
                            @if ($item->addons->isNotEmpty())
                                <div class="small muted">+ {{ $item->addons->pluck('addon_name')->join(', ') }}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="small muted">Kode gerai: <span class="mono">{{ $order->public_code }}</span> · @rupiah($order->total_amount)</div>
            </div>
        @endforeach
        <div class="total-row"><span>Total</span><span>@rupiah($checkout->total_amount)</span></div>
    </div>

    <a class="btn btn-ghost btn-block" href="{{ route('menu') }}">Pesan menu lain</a>
@endsection
