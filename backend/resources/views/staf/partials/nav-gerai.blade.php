{{-- Tab halaman gerai. --}}
<nav class="tabs" aria-label="Menu gerai">
    <a href="{{ route('gerai.index') }}" @class(['tab-on' => request()->routeIs('gerai.index')])>Pesanan</a>
    <a href="{{ route('gerai.menu.index') }}" @class(['tab-on' => request()->routeIs('gerai.menu.*')])>Menu</a>
    <a href="{{ route('gerai.addon.index') }}" @class(['tab-on' => request()->routeIs('gerai.addon.*')])>Add-on</a>
    <a href="{{ route('gerai.bahan.index') }}" @class(['tab-on' => request()->routeIs('gerai.bahan.*')])>Bahan baku</a>
</nav>
