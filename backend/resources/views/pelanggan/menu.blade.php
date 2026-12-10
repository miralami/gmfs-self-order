@extends('layouts.app')

@section('title', 'Menu')
@section('body-class', $cart ? 'has-cart-bar' : '')

@section('topbar')
    <a class="pill" href="{{ route('beranda') }}" title="Ganti nomor meja">Meja {{ $tableNumber }}</a>
@endsection

@section('content')
    @error('keranjang')
        <div class="alert alert-err" role="alert">✕ {{ $message }}</div>
    @enderror

    <div class="layout-menu">
        <section>
            <h1>Menu</h1>
            <p class="muted">{{ $tenants->count() }} gerai. Tambahkan menu dari gerai mana pun ke satu keranjang.</p>

            @if ($categories->isNotEmpty())
                <nav class="chips" aria-label="Kategori">
                    <a href="{{ route('menu') }}" @class(['chip-on' => $categoryId === null])>Semua</a>
                    @foreach ($categories as $category)
                        <a href="{{ route('menu', ['kategori' => $category->id]) }}" @class(['chip-on' => $categoryId === $category->id])>{{ $category->name }}</a>
                    @endforeach
                </nav>
            @endif

            <nav class="chips" aria-label="Lompat ke gerai">
                @foreach ($tenants as $tenant)
                    <a href="#gerai-{{ $tenant->id }}">{{ $tenant->name }}</a>
                @endforeach
            </nav>

            @php($inCart = collect(session('keranjang', []))->filter(fn ($line) => is_array($line))->groupBy('product_id')->map->sum('quantity'))

            @forelse ($tenants as $tenant)
                <div class="card tenant" id="gerai-{{ $tenant->id }}">
                    <div class="tenant-head">
                        <h2>{{ $tenant->name }}</h2>
                        @unless ($tenant->revenue_share_applies)
                            <span class="tenant-tag">Dikelola pengelola GMFS</span>
                        @endunless
                    </div>
                    <div class="products">
                        @foreach ($tenant->products as $product)
                            @php($left = $portions[$product->id]['portions'] ?? null)
                            @php($soldOut = ! $product->is_available || $left === 0)
                            <div @class(['product', 'product-off' => $soldOut])>
                                <div>
                                    <div class="product-name">{{ $product->name }}</div>
                                    @if ($product->description)
                                        <div class="small muted">{{ $product->description }}</div>
                                    @endif
                                    <div class="product-price">@rupiah($product->price)</div>
                                    @if ($soldOut)
                                        <span class="badge badge-off">✕ Habis</span>
                                    @elseif ($left !== null && $left <= 5)
                                        <span class="badge badge-wait">Sisa {{ $left }} porsi</span>
                                    @endif
                                    @if (($inCart[$product->id] ?? 0) > 0)
                                        <div class="in-cart">✓ {{ $inCart[$product->id] }} di keranjang</div>
                                    @endif
                                </div>
                                @if ($soldOut)
                                    <button class="btn btn-ghost btn-block btn-sm" type="button" disabled>Habis</button>
                                @elseif ($product->addons->isNotEmpty())
                                    <a class="btn btn-soft btn-block btn-sm" href="{{ route('menu.produk', $product) }}">Pilih + add-on</a>
                                @else
                                    <form method="post" action="{{ route('keranjang.tambah') }}">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <button class="btn btn-soft btn-block btn-sm" type="submit">+ Tambah</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="card muted">Belum ada menu di kategori ini. <a href="{{ route('menu') }}">Tampilkan semua</a></div>
            @endforelse
        </section>

        <aside class="sticky-side" id="keranjang">
            <div class="card">
                <h2>Keranjang</h2>
                @if ($cart)
                    @include('pelanggan.partials.keranjang', ['editable' => true])

                    @if ($cart['error'])
                        <div class="alert alert-err" style="margin-top:1rem">✕ {{ $cart['error'] }}</div>
                        <button class="btn btn-block" type="button" disabled style="margin-top:.5rem">Lanjut ke pembayaran</button>
                    @else
                        <a class="btn btn-block" href="{{ route('pesanan.baru') }}" style="margin-top:1rem">Lanjut ke pembayaran</a>
                    @endif
                    <form method="post" action="{{ route('keranjang.kosongkan') }}" data-confirm="Kosongkan keranjang?" style="margin-top:.5rem">
                        @csrf
                        <button class="btn btn-ghost btn-block btn-sm" type="submit">Kosongkan keranjang</button>
                    </form>
                @else
                    <p class="muted">Keranjang masih kosong. Pilih menu dari satu atau beberapa gerai di sebelah kiri.</p>
                @endif
            </div>
        </aside>
    </div>

    @if ($cart)
        <div class="cart-bar">
            <div>
                <strong>{{ $cart['count'] }} item · @rupiah($cart['grand_total'])</strong>
                <div class="small">dari {{ count($cart['groups']) }} gerai</div>
            </div>
            <a class="btn btn-accent btn-sm" href="#keranjang">Lihat keranjang</a>
        </div>
    @endif
@endsection
