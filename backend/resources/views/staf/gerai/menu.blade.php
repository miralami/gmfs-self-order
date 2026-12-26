@extends('layouts.staf')

@section('title', 'Menu · '.($tenant?->name ?? 'Gerai'))
@section('area', 'Penyewa gerai')

@section('isi')
    <div class="page-head">
        <h1>Daftar menu</h1>
        <a class="btn" href="{{ route('gerai.menu.create') }}">+ Menu baru</a>
    </div>

    @if ($products->isEmpty())
        <div class="empty">Belum ada menu. Tambahkan menu pertama supaya gerai tampil di layar pelanggan.</div>
    @endif

    <div class="daftar">
        @foreach ($products as $product)
            @php($left = $portions[$product->id]['portions'] ?? null)
            <article @class(['daftar-baris', 'daftar-mati' => ! $product->is_active])>
                <div class="daftar-isi">
                    @if ($product->photoUrl())
                        <img class="foto-kecil" src="{{ $product->photoUrl() }}" alt="" loading="lazy">
                    @endif
                    <div>
                        <strong class="daftar-nama">{{ $product->name }}</strong>
                        <div>@rupiah($product->price) <span class="muted">· {{ $product->category?->name ?? 'tanpa kategori' }}</span></div>
                        @if ($product->ingredients->isNotEmpty())
                            <div class="small muted">Resep: {{ $product->ingredients->map(fn ($ingredient) => $ingredient->pivot->quantity.' '.$ingredient->unit.' '.$ingredient->name)->join(', ') }}</div>
                        @endif
                        @if ($product->addons->isNotEmpty())
                            <div class="small muted">Add-on: {{ $product->addons->pluck('name')->join(', ') }}</div>
                        @endif
                    </div>
                </div>
                <div class="daftar-status">
                    @if (! $product->is_active)
                        <span class="badge badge-off">Diarsipkan</span>
                    @elseif (! $product->is_available)
                        <span class="badge badge-off">✕ Ditandai habis</span>
                    @elseif ($left === 0)
                        <span class="badge badge-off">✕ Habis: {{ implode(', ', $portions[$product->id]['short']) }}</span>
                    @elseif ($left !== null)
                        <span class="badge {{ $left <= 5 ? 'badge-wait' : 'badge-ok' }}">Sisa {{ $left }} porsi</span>
                    @else
                        <span class="badge badge-ok">✓ Tersedia</span>
                    @endif
                </div>
                <div class="daftar-aksi">
                    @if (! $product->is_active)
                        <form method="post" action="{{ route('gerai.menu.arsip', $product) }}">
                            @csrf
                            <button class="btn btn-soft btn-sm" type="submit">Aktifkan</button>
                        </form>
                    @elseif ($product->is_available && $left === 0)
                        <a class="btn btn-soft btn-sm" href="{{ route('gerai.bahan.index') }}">Isi stok</a>
                    @else
                        <form method="post" action="{{ route('gerai.menu.ketersediaan', $product) }}">
                            @csrf
                            <button class="btn btn-soft btn-sm" type="submit">{{ $product->is_available ? 'Tandai habis' : 'Tersedia lagi' }}</button>
                        </form>
                    @endif
                    <a class="btn btn-ghost btn-sm" href="{{ route('gerai.menu.edit', $product) }}" aria-label="Ubah {{ $product->name }}">Ubah</a>
                </div>
            </article>
        @endforeach
    </div>
@endsection
