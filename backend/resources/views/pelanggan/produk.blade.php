@extends('layouts.app')

@section('title', $product->name)
@section('main-class', 'wrap-narrow')

@section('topbar')
    <a class="pill" href="{{ route('menu') }}#gerai-{{ $product->tenant_id }}">‹ Kembali ke menu</a>
@endsection

@section('content')
    @php($soldOut = ! $product->is_available || $portion['portions'] === 0)

    <div class="card stack">
        <div class="small muted">{{ $product->tenant->name }}</div>
        <h1>{{ $product->name }}</h1>
        @if ($product->description)
            <p class="muted">{{ $product->description }}</p>
        @endif
        <div class="product-price big">@rupiah($product->price)</div>
        @if ($soldOut)
            <div class="alert alert-err">✕ Menu ini sedang habis.</div>
        @endif
    </div>

    @unless ($soldOut)
        <form method="post" action="{{ route('keranjang.tambah') }}" class="card stack">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">

            <h2>Add-on (boleh lebih dari satu)</h2>
            <div class="choice">
                @foreach ($product->addons as $addon)
                    @php($addonOut = ! $addon->is_available || ($addonPortions[$addon->id]['portions'] ?? null) === 0)
                    <label @class(['choice-off' => $addonOut])>
                        <input type="checkbox" name="addon_ids[]" value="{{ $addon->id }}" @disabled($addonOut)>
                        <span>
                            <strong>{{ $addon->name }}</strong>
                            <span class="small muted">
                                + @rupiah($addon->price)
                                @if ($addonOut)
                                    · <span class="badge badge-off">✕ Habis</span>
                                @endif
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
            <p class="small muted">Add-on yang habis tidak bisa dipilih, tetapi {{ $product->name }} tetap bisa dipesan tanpa add-on itu.</p>

            <div class="field" style="max-width:160px">
                <label for="quantity">Jumlah</label>
                <input id="quantity" type="number" name="quantity" min="1" max="{{ min(50, $portion['portions'] ?? 50) }}" value="1" inputmode="numeric">
            </div>

            <button class="btn btn-block" type="submit">Tambah ke keranjang</button>
        </form>
    @endunless
@endsection
