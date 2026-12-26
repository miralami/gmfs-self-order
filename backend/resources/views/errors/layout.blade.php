{{-- Halaman galat berdiri sendiri: tidak menyentuh sesi atau basis data. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · GMFS Pemesanan Mandiri</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="topbar">
        <div class="wrap">
            <a class="brand" href="{{ url('/') }}"><span class="brand-mark"><span>GAJAH</span><span>MADA</span><span>FOOD</span><span>STREET</span></span>
                <small>Pemesanan mandiri</small></a>
        </div>
    </header>
    <main class="wrap-narrow">
        <h1 class="mt-lg">@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="row-wrap mt">@yield('action')</div>
        <p class="small muted mt-lg">Kode galat @yield('code')</p>
    </main>
</body>
</html>
