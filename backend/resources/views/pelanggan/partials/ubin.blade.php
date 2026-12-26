{{-- Isi satu ubin menu: teks di kiri, gambar di kanan, seperti layar kios. $product, $left, $count, $note, $soldOut. --}}
<span class="tile-text">
    <span class="tile-name">{{ $product->name }}</span>
    @if ($product->description)
        <span class="tile-desc">{{ $product->description }}</span>
    @endif
    <span class="tile-price">@rupiah($product->price)</span>
    @if ($soldOut)
        <span class="badge badge-off">✕ {{ $note }}</span>
    @elseif ($left !== null && $left <= 5)
        <span class="badge badge-wait">Sisa {{ $left }} porsi</span>
    @elseif ($note)
        <span class="tile-note">{{ $note }}</span>
    @endif
</span>
<span class="tile-pic">
    @include('pelanggan.partials.foto')
    <span data-live-region="jumlah-{{ $product->id }}">@if ($count > 0)<span class="tile-count" data-pop="ubin-{{ $product->id }}">{{ $count }}</span>@endif</span>
</span>
