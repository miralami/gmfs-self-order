{{-- Tab halaman pengelola. --}}
<nav class="tabs" aria-label="Menu pengelola">
    <a href="{{ route('pengelola.index') }}" @class(['tab-on' => request()->routeIs('pengelola.index')])>Ringkasan</a>
    <a href="{{ route('pengelola.bagi-hasil') }}" @class(['tab-on' => request()->routeIs('pengelola.bagi-hasil')])>Bagi hasil</a>
    <a href="{{ route('pengelola.pesanan') }}" @class(['tab-on' => request()->routeIs('pengelola.pesanan*')])>Riwayat pesanan</a>
    <a href="{{ route('pengelola.menu') }}" @class(['tab-on' => request()->routeIs('pengelola.menu')])>Menu &amp; stok gerai</a>
    <a href="{{ route('pengelola.gerai.index') }}" @class(['tab-on' => request()->routeIs('pengelola.gerai.*')])>Gerai</a>
    <a href="{{ route('pengelola.akun.index') }}" @class(['tab-on' => request()->routeIs('pengelola.akun.*')])>Akun staf</a>
    <a href="{{ route('pengelola.kategori.index') }}" @class(['tab-on' => request()->routeIs('pengelola.kategori.*')])>Kategori</a>
</nav>
