<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @hasSection('refresh')
        <meta http-equiv="refresh" content="@yield('refresh')">
    @endif
    <title>@yield('title', 'Pesan') · GMFS Pemesanan Mandiri</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="@yield('body-class')">
    <header class="topbar">
        <div class="wrap">
            <a class="brand" href="{{ auth()->check() ? \App\Http\Controllers\Web\AuthController::homeFor(auth()->user()) : route('beranda') }}">
                Gajah Mada Food Street
                <small>@yield('area', 'Pemesanan mandiri')</small>
            </a>
            <div class="meta">
                @yield('topbar')
                @auth
                    <span class="small">{{ auth()->user()->name }}</span>
                    <form method="post" action="{{ route('keluar') }}" class="inline">
                        @csrf
                        <button class="btn btn-sm btn-soft" type="submit">Keluar</button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main class="@yield('main-class', 'wrap')">
        @if (session('status'))
            <div class="alert alert-ok" role="status">✓ {{ session('status') }}</div>
        @endif
        @if (session('warning'))
            <div class="alert alert-warn" role="alert">! {{ session('warning') }}</div>
        @endif
        @if (session('payment_error'))
            <div class="alert alert-err" role="alert">✕ {{ session('payment_error') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="footer">Prototipe penelitian · pembayaran QRIS memakai lingkungan uji (sandbox) Midtrans, tanpa dana riil.</footer>

    <script>
        // Satu ketukan, satu kiriman: tombol kirim dinonaktifkan setelah ditekan.
        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
                event.preventDefault();
                return;
            }
            form.querySelectorAll('button[type=submit]').forEach(function (button) {
                button.disabled = true;
            });
        });
    </script>
</body>
</html>
