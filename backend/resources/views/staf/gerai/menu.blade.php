@extends('layouts.staf')

@section('title', 'Menu · '.($tenant?->name ?? 'Gerai'))
@section('area', 'Penyewa gerai')

@section('isi')
    <div class="page-head">
        <div>
            <h1>Daftar menu</h1>
            <p class="muted">Menu yang aktif tampil di halaman pelanggan. Menu otomatis habis kalau salah satu bahan resepnya kurang.</p>
        </div>
        <a class="btn" href="{{ route('gerai.menu.create') }}">+ Menu baru</a>
    </div>

    <div class="card table-wrap">
        <table class="lipat">
            <thead>
                <tr><th>Menu</th><th>Kategori</th><th class="num">Harga</th><th>Resep</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    @php($left = $portions[$product->id]['portions'] ?? null)
                    <tr @class(['row-off' => ! $product->is_active])>
                        <td data-l="Menu">
                            @if ($product->photoUrl())
                                <img class="foto-kecil" src="{{ $product->photoUrl() }}" alt="" loading="lazy">
                            @endif
                            <strong>{{ $product->name }}</strong>
                            @if ($product->addons->isNotEmpty())
                                <div class="small muted">Add-on: {{ $product->addons->pluck('name')->join(', ') }}</div>
                            @endif
                        </td>
                        <td data-l="Kategori">{{ $product->category?->name ?? '-' }}</td>
                        <td data-l="Harga" class="num">@rupiah($product->price)</td>
                        <td data-l="Resep" class="small">
                            @forelse ($product->ingredients as $ingredient)
                                {{ $ingredient->pivot->quantity }} {{ $ingredient->unit }} {{ $ingredient->name }}@if (! $loop->last), @endif
                            @empty
                                <span class="muted">tanpa stok</span>
                            @endforelse
                        </td>
                        <td data-l="Status">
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
                        </td>
                        <td data-l="Aksi">
                            <div class="row-wrap">
                                <a class="btn btn-ghost btn-sm" href="{{ route('gerai.menu.edit', $product) }}">Ubah</a>
                                @if ($product->is_active)
                                    <form method="post" action="{{ route('gerai.menu.ketersediaan', $product) }}">
                                        @csrf
                                        <button class="btn btn-soft btn-sm" type="submit">{{ $product->is_available ? 'Tandai habis' : 'Tersedia lagi' }}</button>
                                    </form>
                                @endif
                                <form method="post" action="{{ route('gerai.menu.arsip', $product) }}" data-confirm="{{ $product->is_active ? 'Arsipkan '.$product->name.'? Menu ini tidak tampil lagi di pelanggan; riwayat pesanan tetap aman.' : 'Tampilkan lagi '.$product->name.'?' }}">
                                    @csrf
                                    <button class="btn btn-ghost btn-sm" type="submit">{{ $product->is_active ? 'Arsipkan' : 'Aktifkan' }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada menu.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
