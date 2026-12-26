@extends('layouts.app')

@section('title', 'Menu')
@section('body-class', 'kios'.($cart ? ' has-cart-bar' : ''))

@section('topbar')
    <a class="pill" href="{{ route('beranda') }}" title="Ganti nomor meja">Meja {{ $tableNumber }}</a>
@endsection

@php($inCart = collect(session('keranjang', []))->filter(fn ($line) => is_array($line))->groupBy('product_id')->map->sum('quantity'))

@section('content')
    <div class="catalog" id="menu">
        <a class="gerai-now" href="#pilih-gerai">
            <span>
                <small>Gerai</small>
                <strong data-gerai-now>{{ $tenants->first()?->name ?? 'Semua gerai' }}</strong>
            </span>
            <span>Ganti gerai</span>
        </a>

        <nav class="gerai-list" id="pilih-gerai" aria-labelledby="judul-gerai">
            <h2 id="judul-gerai">Pilih gerai</h2>
            <div class="gerai-cards">
                @foreach ($tenants as $tenant)
                    @php($cover = $tenant->products->first(fn ($product) => $product->photo_path !== null) ?? $tenant->products->first())
                    <a class="gerai-card" href="#gerai-{{ $tenant->id }}">
                        <span class="tile-pic">
                            @include('pelanggan.partials.foto', ['product' => $cover])
                        </span>
                        <span>
                            <strong>{{ $tenant->name }}</strong>
                            <small>{{ $tenant->products->take(3)->pluck('name')->join(', ') }}</small>
                        </span>
                    </a>
                @endforeach
            </div>
            <a class="btn btn-ghost btn-block sheet-close" href="#menu">Tutup</a>
        </nav>

        <div class="catalog-main">
            <div class="kios-head">
                <div>
                    <h1>Mau pesan apa?</h1>
                    <p class="muted mb-0">{{ ucfirst(\App\Support\GeraiCount::phrase($tenants->pluck('revenue_share_applies'))) }}, satu kali bayar.</p>
                </div>
                @if ($categories->isNotEmpty())
                    <nav class="chips" aria-label="Kategori">
                        <a href="{{ route('menu') }}" @class(['chip-on' => $categoryId === null])>Semua</a>
                        @foreach ($categories as $category)
                            <a href="{{ route('menu', ['kategori' => $category->id]) }}" @class(['chip-on' => $categoryId === $category->id])>{{ $category->name }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>

            @include('pelanggan.partials.pesanan-saya')

            @forelse ($tenants as $tenant)
                <section class="tenant" id="gerai-{{ $tenant->id }}">
                    <div class="tenant-head">
                        <h2>{{ $tenant->name }}</h2>
                        <span>{{ $tenant->revenue_share_applies ? '' : 'Bar milik pengelola, ' }}{{ $tenant->products->count() }} menu, mulai @rupiah($tenant->products->min('price'))</span>
                    </div>
                    <div class="tiles">
                        @foreach ($tenant->products as $product)
                            @php($left = $portions[$product->id]['portions'] ?? null)
                            @php($soldOut = ! $product->is_available || $left === 0)
                            @php($count = $inCart[$product->id] ?? 0)
                            @php($withAddons = $product->addons->isNotEmpty())
                            @if ($soldOut)
                                <div class="tile tile-off">
                                    @include('pelanggan.partials.ubin', ['note' => 'Habis'])
                                </div>
                            @elseif ($withAddons)
                                <a class="tile" href="{{ route('menu.produk', $product) }}">
                                    @include('pelanggan.partials.ubin', ['note' => 'Pilih + add-on'])
                                </a>
                            @else
                                <form method="post" action="{{ route('keranjang.tambah') }}" data-live="tambah-{{ $product->id }}">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <button class="tile" type="submit" aria-label="Tambah {{ $product->name }}, {{ \App\Support\Rupiah::format($product->price) }}{{ $count > 0 ? ', sudah '.$count.' di pesanan' : '' }}">
                                        @include('pelanggan.partials.ubin', ['note' => null])
                                    </button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="empty">Belum ada menu di kategori ini. <a href="{{ route('menu') }}">Tampilkan semua</a></div>
            @endforelse
        </div>

        <aside class="order-panel" id="keranjang" aria-label="Pesanan Anda" data-live-region="pesanan">
            <div class="bon">
                <div class="bon-kertas">
                    <div class="bon-head">
                        <h2>Pesanan Anda</h2>
                        @if ($cart)
                            <form method="post" action="{{ route('keranjang.kosongkan') }}" data-confirm="Kosongkan semua pesanan?" data-live="kosongkan">
                                @csrf
                                <button class="link-btn" type="submit">Kosongkan</button>
                            </form>
                        @endif
                    </div>
                    @error('keranjang')
                        <div class="alert alert-err mt" role="alert">✕ {{ $message }}</div>
                    @enderror
                    @if ($cart)
                        <div class="bon-isi">
                            @include('pelanggan.partials.keranjang')
                        </div>
                        <div class="total-row"><span>Total</span><span data-count="total">@rupiah($cart['grand_total'])</span></div>
                        <div class="small muted">{{ $cart['count'] }} item dari {{ $cart['gerai_phrase'] }}</div>
                    @else
                        <p class="muted mt">Masih kosong. Ketuk menu dari gerai mana saja untuk menambahkannya.</p>
                    @endif
                </div>
            </div>
            @if ($cart)
                @if ($cart['error'])
                    <div class="alert alert-err">✕ {{ $cart['error'] }}</div>
                    <button class="btn btn-block btn-xl" type="button" disabled>Lanjut ke pembayaran</button>
                @else
                    <a class="btn btn-block btn-xl" href="{{ route('pesanan.baru') }}">Lanjut ke pembayaran</a>
                @endif
            @endif
            <a class="btn btn-ghost btn-block sheet-close" href="#menu">Tambah menu lain</a>
        </aside>
    </div>

    <div data-live-region="kabar" class="sr-only" aria-live="polite">{{ $cart ? $cart['count'].' item, total '.\App\Support\Rupiah::format($cart['grand_total']) : '' }}</div>
    <div data-live-region="bilah">
    @if ($cart)
        <a class="cart-bar" href="#keranjang" data-key="bilah">
            <span class="cart-count" data-pop="bilah">{{ $cart['count'] }}</span>
            <span>Lihat pesanan</span>
            <strong data-count="bilah">@rupiah($cart['grand_total'])</strong>
        </a>
    @endif
    </div>

    <script>
        // Tandai gerai yang sedang terlihat, di tombol "Ganti gerai" dan di daftarnya.
        (function () {
            if (!('IntersectionObserver' in window)) { return; }
            var now = document.querySelector('[data-gerai-now]');
            var links = {};
            document.querySelectorAll('.gerai-card').forEach(function (link) { links[link.hash.slice(1)] = link; });
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) { return; }
                    Object.keys(links).forEach(function (id) {
                        links[id].classList.toggle('on', id === entry.target.id);
                    });
                    now.textContent = links[entry.target.id].querySelector('strong').textContent;
                });
            }, { rootMargin: '-25% 0px -70% 0px' });
            document.querySelectorAll('.tenant').forEach(function (section) { observer.observe(section); });
        })();
    </script>
@endsection
