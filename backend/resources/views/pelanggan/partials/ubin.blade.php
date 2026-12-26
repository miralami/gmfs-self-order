{{-- Isi satu ubin menu: gambar, nama dan harga, lalu tombol tambah di kanan. $product, $left, $count, $soldOut, $withAddons. --}}
<span @class(['tile-pic', 'tile-pic-foto' => $product->photoUrl() !== null])>
    @include('pelanggan.partials.foto')
</span>
<span class="tile-text">
    <span class="tile-name">{{ $product->name }}</span>
    @if ($product->description)
        <span class="tile-desc">{{ $product->description }}</span>
    @endif
    <span class="tile-price">@rupiah($product->price)</span>
    @if ($soldOut)
        <span class="badge badge-off">✕ Habis</span>
    @elseif ($left !== null && $left <= 5)
        <span class="badge badge-wait">Sisa {{ $left }} porsi</span>
    @elseif ($withAddons)
        <span class="tile-note">Bisa pilih tambahan</span>
    @endif
</span>
@unless ($soldOut)
    <span class="tile-add">
        <span aria-hidden="true" @class(['tile-tambah' => ! $withAddons])>{{ $withAddons ? 'Pilih' : '+' }}</span>
        <span data-live-region="jumlah-{{ $product->id }}">@if ($count > 0)<span class="tile-count" data-pop="ubin-{{ $product->id }}">{{ $count }}</span>@endif</span>
    </span>
@endunless
