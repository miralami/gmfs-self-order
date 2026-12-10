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

            <nav class="chips" aria-label="Lompat ke gerai">
                @foreach ($tenants as $tenant)
                    <a href="#gerai-{{ $tenant->id }}">{{ $tenant->name }}</a>
                @endforeach
            </nav>

            @foreach ($tenants as $tenant)
                <div class="card tenant" id="gerai-{{ $tenant->id }}">
                    <div class="tenant-head">
                        <h2>{{ $tenant->name }}</h2>
                        @unless ($tenant->revenue_share_applies)
                            <span class="tenant-tag">Dikelola pengelola GMFS</span>
                        @endunless
                    </div>
                    <div class="products">
                        @foreach ($tenant->products as $product)
                            <div class="product">
                                <div>
                                    <div class="product-name">{{ $product->name }}</div>
                                    <div class="product-price">@rupiah($product->price)</div>
                                    @if (($quantities[$product->id] ?? 0) > 0)
                                        <div class="in-cart">✓ {{ $quantities[$product->id] }} di keranjang</div>
                                    @endif
                                </div>
                                <form method="post" action="{{ route('keranjang.tambah') }}">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <button class="btn btn-soft btn-block btn-sm" type="submit">+ Tambah</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>

        <aside class="sticky-side" id="keranjang">
            <div class="card">
                <h2>Keranjang</h2>
                @if ($cart)
                    @include('pelanggan.partials.keranjang', ['editable' => true])

                    <a class="btn btn-block" href="{{ route('pesanan.baru') }}" style="margin-top:1rem">Lanjut ke pembayaran</a>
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
