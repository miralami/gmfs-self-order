<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @hasSection('refresh')
        <noscript><meta http-equiv="refresh" content="@yield('refresh')"></noscript>
    @endif
    <title>@yield('title', 'Pesan') · GMFS Pemesanan Mandiri</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    <link rel="preload" href="{{ asset('fonts/atkinson-hyperlegible-next-normal-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/bricolage-grotesque-normal-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}" defer></script>
</head>
{{-- Layar bersama kembali ke awal bila ditinggal; waktunya di config/kiosk.php, kerjanya di app.js. --}}
@php($idle = auth()->guest() && session()->has('perangkat_bersama') && ! request()->routeIs('beranda', 'masuk') ? (int) config('kiosk.shared_idle_seconds') : 0)
<body class="@yield('body-class')" @if ($idle > 0) data-idle="{{ $idle }}" @endif @hasSection('refresh') data-refresh="@yield('refresh')" @endif>
    <a class="skip" href="#@yield('skip', 'isi')">Lewati ke isi halaman</a>
    <header class="topbar">
        <div class="wrap">
            <a class="brand" href="{{ auth()->check() ? \App\Http\Controllers\Web\AuthController::homeFor(auth()->user()) : route('beranda') }}">
                <span class="brand-mark"><span>GAJAH</span><span>MADA</span><span>FOOD</span><span>STREET</span></span>
                <small>@yield('area', 'Pemesanan mandiri')</small>
            </a>
            <div class="meta">
                @yield('topbar')
                @auth
                    <span class="account small">{{ auth()->user()->name }}</span>
                    <form method="post" action="{{ route('keluar') }}" class="inline">
                        @csrf
                        <button class="btn btn-sm btn-ghost" type="submit">Keluar</button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main id="isi" tabindex="-1" class="@yield('main-class', 'wrap')">
        <div data-live-region="pesan">
        @if (session('status'))
            <div class="alert alert-ok" role="status">✓ {{ session('status') }}</div>
        @endif
        @if (session('warning'))
            <div class="alert alert-warn" role="alert">! {{ session('warning') }}</div>
        @endif
        </div>

        @yield('content')
    </main>

    <footer class="footer">
        @hasSection('footer')
            <p>Prototipe penelitian. Menu dan harga setiap gerai masih contoh, bukan daftar menu aslinya.</p>
            <p>Pembayaran QRIS memakai lingkungan uji (<em>sandbox</em>) Midtrans, tanpa dana riil.</p>
        @else
            <p>Prototipe penelitian, menu dan harga masih contoh.</p>
        @endif
    </footer>

    @if ($idle > 0)
        <dialog class="masih" aria-labelledby="masih-judul">
            <h2 id="masih-judul">Masih memesan?</h2>
            <p>Layar kembali ke awal dalam <strong data-idle-sisa>20</strong> detik, dan pesanan yang belum dibayar dikosongkan.</p>
            <button class="btn btn-block btn-xl" type="button" data-idle-lanjut>Ya, lanjutkan</button>
            <form method="post" action="{{ route('selesai') }}" data-idle-selesai>
                @csrf
                <button class="btn btn-ghost btn-block" type="submit">Selesai</button>
            </form>
        </dialog>
    @endif
</body>
</html>
