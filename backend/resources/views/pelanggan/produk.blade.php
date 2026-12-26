@extends('layouts.app')

@section('title', $product->name)
@section('body-class', 'kios')

@section('topbar')
    <span class="pill">Meja {{ $tableNumber }}</span>
@endsection

@php($soldOut = ! $product->is_available || $portion['portions'] === 0)

@section('content')
    <div class="kios-head">
        <a class="btn btn-ghost btn-back" href="{{ route('menu') }}#gerai-{{ $product->tenant_id }}" aria-label="Kembali ke menu">‹</a>
        <div>
            <h1>{{ $product->name }}</h1>
            <p class="muted mb-0">{{ $product->tenant->name }}</p>
        </div>
    </div>

    <form method="post" action="{{ route('keranjang.tambah') }}" class="customize" data-price="{{ $product->price }}">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">

        <div>
            @if ($product->description)
                <p>{{ $product->description }}</p>
            @endif
            @if ($soldOut)
                <div class="alert alert-err">✕ Menu ini sedang habis.</div>
            @elseif ($product->addons->isNotEmpty())
                <h2>Tambah add-on?</h2>
                <p class="muted">Boleh pilih beberapa, boleh juga tidak.</p>
                <div class="options">
                    @foreach ($product->addons as $addon)
                        @php($addonOut = ! $addon->is_available || ($addonPortions[$addon->id]['portions'] ?? null) === 0)
                        <label @class(['option', 'option-off' => $addonOut])>
                            <input type="checkbox" name="addon_ids[]" value="{{ $addon->id }}" data-price="{{ $addon->price }}" data-name="{{ $addon->name }}" @disabled($addonOut)>
                            <span>
                                <strong>{{ $addon->name }}</strong>
                                + @rupiah($addon->price)
                                @if ($addonOut)
                                    <span class="badge badge-off">✕ Habis</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="customize-side">
            @if ($product->photoUrl())
                <img class="customize-foto" src="{{ $product->photoUrl() }}" alt="Foto {{ $product->name }}">
            @else
                <div class="customize-pic">@include('pelanggan.partials.gambar', ['name' => $product->name, 'category' => $product->category?->name])</div>
            @endif
            <strong>{{ $product->name }}</strong>
            <div class="small muted" data-chosen>@rupiah($product->price)</div>
            @unless ($soldOut)
                <div class="stepper stepper-lg">
                    <button class="btn btn-step" type="button" data-step="-1" aria-label="Kurangi jumlah">−</button>
                    <label class="sr-only" for="quantity">Jumlah</label>
                    <input id="quantity" type="number" name="quantity" min="1" max="{{ min(50, $portion['portions'] ?? 50) }}" value="1" inputmode="numeric">
                    <button class="btn btn-step" type="button" data-step="1" aria-label="Tambah jumlah">+</button>
                </div>
                <button class="btn btn-block btn-xl" type="submit">Tambah <span data-total>@rupiah($product->price)</span></button>
            @endunless
        </aside>
    </form>

    <script>
        // Hanya menampilkan perkiraan harga; server tetap menghitung ulang harga dan stok.
        (function () {
            var form = document.querySelector('.customize');
            var quantity = form.querySelector('#quantity');
            if (!quantity) { return; }
            var rupiah = function (amount) { return 'Rp ' + String(amount).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
            var show = function () {
                var unit = Number(form.dataset.price);
                var names = [];
                form.querySelectorAll('input[type=checkbox]:checked').forEach(function (box) {
                    unit += Number(box.dataset.price);
                    names.push(box.dataset.name);
                });
                var count = Math.min(Math.max(parseInt(quantity.value, 10) || 1, 1), Number(quantity.max));
                form.querySelector('[data-chosen]').textContent = names.length ? '+ ' + names.join(', ') : rupiah(unit);
                form.querySelector('[data-total]').textContent = rupiah(unit * count);
            };
            form.querySelectorAll('[data-step]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var next = (parseInt(quantity.value, 10) || 1) + Number(button.dataset.step);
                    quantity.value = Math.min(Math.max(next, 1), Number(quantity.max));
                    show();
                });
            });
            form.addEventListener('input', show);
            show();
        })();
    </script>
@endsection
