@extends('layouts.app')

@section('title', 'Menu')
@section('body-class', 'kios'.($cart ? ' has-cart-bar' : ''))

@section('skip', 'daftar-menu')

@section('topbar')
    <a class="pill" href="{{ route('beranda', ['ganti' => 1]) }}">Meja {{ $tableNumber }} <small>Ganti</small></a>
@endsection

@php($inCart = collect(session('keranjang', []))->filter(fn ($line) => is_array($line))->groupBy('product_id')->map->sum('quantity'))

@section('content')
    <div class="catalog" id="menu">
        <a class="gerai-now" href="#pilih-gerai">
            <span>
                <small>Sedang dilihat</small>
                <strong data-gerai-now>{{ $tenants->first()?->name ?? 'Semua gerai' }}</strong>
            </span>
            <span>Pilih gerai</span>
        </a>

        <nav class="gerai-list" id="pilih-gerai" aria-labelledby="judul-gerai">
            <h2 id="judul-gerai">Pilih gerai</h2>
            <div class="gerai-cards">
                @foreach ($tenants as $tenant)
                    @php($cover = $tenant->products->first(fn ($product) => $product->photo_path !== null))
                    <a class="gerai-card" href="#gerai-{{ $tenant->id }}">
                        @if ($cover)
                            <span class="tile-pic tile-pic-foto">@include('pelanggan.partials.foto', ['product' => $cover])</span>
                        @endif
                        <span>
                            <strong>{{ $tenant->name }}</strong>
                            <small>{{ $tenant->products->take(3)->pluck('name')->join(', ') }}</small>
                        </span>
                    </a>
                @endforeach
            </div>
            <a class="btn btn-ghost btn-block sheet-close" href="#menu">Tutup</a>
        </nav>

        <div class="catalog-main" id="daftar-menu" tabindex="-1">
            <div class="kios-head">
                <div class="kios-title">
                    <h1>Mau pesan apa?</h1>
                    @if ($categoryId === null && $search === '')
                        <p class="muted mb-0">{{ ucfirst(\App\Support\GeraiCount::phrase($tenants->pluck('revenue_share_applies'))) }}, satu kali bayar.</p>
                    @endif
                </div>
                {{-- Fitur tambahan DM-21: dengan JavaScript daftar tersaring sambil mengetik, tanpa JavaScript lewat ?cari=. --}}
                <form method="get" action="{{ route('menu') }}" class="cari" role="search" data-cari>
                    <input type="search" name="cari" value="{{ $search }}" placeholder="Cari menu atau gerai" aria-label="Cari menu atau gerai" autocomplete="off" enterkeyhint="search">
                    <noscript><button class="btn" type="submit">Cari</button></noscript>
                </form>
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
                <section class="tenant" id="gerai-{{ $tenant->id }}" data-nama="{{ $tenant->name }}">
                    <div class="tenant-head">
                        <h2>{{ $tenant->name }}</h2>
                        <span>{{ $tenant->revenue_share_applies ? '' : 'Minuman, ' }}{{ $tenant->products->count() }} menu, mulai @rupiah($tenant->products->min('price'))</span>
                    </div>
                    <div class="tiles">
                        @foreach ($tenant->products as $product)
                            @php($left = $portions[$product->id]['portions'] ?? null)
                            @php($soldOut = ! $product->is_available || $left === 0)
                            @php($count = $inCart[$product->id] ?? 0)
                            @php($withAddons = $product->addons->isNotEmpty())
                            @if ($soldOut)
                                <div class="tile tile-off" data-nama="{{ $product->name }}">
                                    @include('pelanggan.partials.ubin')
                                </div>
                            @elseif ($withAddons)
                                <a class="tile" href="{{ route('menu.produk', $product) }}" data-nama="{{ $product->name }}">
                                    @include('pelanggan.partials.ubin')
                                </a>
                            @else
                                <form method="post" action="{{ route('keranjang.tambah') }}" data-live="tambah-{{ $product->id }}">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <button class="tile" type="submit" data-nama="{{ $product->name }}" aria-label="Tambah {{ $product->name }}, {{ \App\Support\Rupiah::format($product->price) }}{{ $count > 0 ? ', sudah '.$count.' di pesanan' : '' }}">
                                        @include('pelanggan.partials.ubin')
                                    </button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="empty">{{ $search === '' ? 'Belum ada menu di kategori ini.' : 'Tidak ada menu atau gerai bernama "'.$search.'".' }} <a href="{{ route('menu') }}">Tampilkan semua</a></div>
            @endforelse
            <div class="empty" data-cari-kosong hidden>Tidak ada menu atau gerai dengan kata itu. Coba kata lain, atau hapus pencariannya.</div>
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
            <div class="order-actions">
            @if ($cart)
                @if ($cart['error'])
                    <div class="alert alert-err">✕ {{ $cart['error'] }}</div>
                    <button class="btn btn-block btn-xl" type="button" disabled>Lanjut ke pembayaran</button>
                @else
                    <a class="btn btn-block btn-xl" href="{{ route('pesanan.baru') }}">Lanjut ke pembayaran</a>
                @endif
            @endif
            <a class="btn btn-ghost btn-block sheet-close" href="#menu">Tambah menu lain</a>
            </div>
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
        // Tandai gerai yang sedang terlihat: bagian yang tepat berada di bawah bilah atas. Gerai yang
        // dipilih dari daftar tetap ditandai sampai layar digulir sendiri, walau letaknya di akhir halaman.
        (function () {
            var now = document.querySelector('[data-gerai-now]');
            var links = {};
            document.querySelectorAll('.gerai-card').forEach(function (link) { links[link.hash.slice(1)] = link; });
            var sections = Array.prototype.slice.call(document.querySelectorAll('.tenant'));
            var current = null;
            var picked = document.getElementById(window.location.hash.slice(1));
            picked = picked && picked.matches('.tenant') ? picked : null;
            var waiting = false;
            var mark = function () {
                waiting = false;
                var found = picked && !picked.hidden ? picked : null;
                if (found === null) {
                    sections.forEach(function (section) {
                        if (!section.hidden && (found === null || section.getBoundingClientRect().top <= 200)) { found = section; }
                    });
                }
                if (found === null || found.id === current) { return; }
                current = found.id;
                Object.keys(links).forEach(function (id) { links[id].classList.toggle('on', id === current); });
                now.textContent = found.dataset.nama;
            };
            var later = function () {
                if (!waiting) { waiting = true; window.requestAnimationFrame(mark); }
            };
            document.querySelectorAll('.gerai-card').forEach(function (link) {
                link.addEventListener('click', function () { picked = document.getElementById(link.hash.slice(1)); later(); });
            });
            ['wheel', 'touchmove', 'keydown'].forEach(function (name) {
                window.addEventListener(name, function () { picked = null; }, { passive: true });
            });
            window.addEventListener('scroll', later, { passive: true });
            window.addEventListener('load', later);
            window.addEventListener('resize', later);
            document.addEventListener('daftar-berubah', later);
            mark();
        })();
    </script>
@endsection
