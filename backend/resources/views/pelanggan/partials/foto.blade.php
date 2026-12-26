{{-- Foto menu, atau gambar garis bila gerai belum mengunggahnya. Hiasan di samping nama menu. --}}
@if ($product->photoUrl())
    <img class="foto" src="{{ $product->photoUrl() }}" alt="" loading="lazy" decoding="async">
@else
    @include('pelanggan.partials.gambar', ['name' => $product->name, 'category' => $product->category?->name])
@endif
