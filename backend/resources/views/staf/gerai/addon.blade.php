@extends('layouts.staf')

@section('title', 'Add-on · '.($tenant?->name ?? 'Gerai'))
@section('area', 'Penyewa gerai')

@section('isi')
    <h1>Add-on</h1>
    <p class="muted">Pilihan tambahan untuk menu, misalnya keju atau telur. Menu yang menawarkannya dipilih di halaman Ubah menu.</p>

    <div class="layout-menu">
        <div class="daftar">
            @forelse ($addons as $addon)
                @php($left = $portions[$addon->id]['portions'] ?? null)
                <article @class(['daftar-baris', 'daftar-mati' => ! $addon->is_active])>
                    <div class="daftar-isi">
                        <div>
                            <strong class="daftar-nama">{{ $addon->name }}</strong>
                            <div>+ @rupiah($addon->price)</div>
                            <div class="small muted">{{ $addon->products->isEmpty() ? 'Belum dipakai menu mana pun' : 'Untuk '.$addon->products->pluck('name')->join(', ') }}</div>
                            @if ($addon->ingredients->isNotEmpty())
                                <div class="small muted">Resep: {{ $addon->ingredients->map(fn ($ingredient) => $ingredient->pivot->quantity.' '.$ingredient->unit.' '.$ingredient->name)->join(', ') }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="daftar-status">
                        @if (! $addon->is_active)
                            <span class="badge badge-off">Diarsipkan</span>
                        @elseif (! $addon->is_available)
                            <span class="badge badge-off">✕ Ditandai habis</span>
                        @elseif ($left === 0)
                            <span class="badge badge-off">✕ Habis: {{ implode(', ', $portions[$addon->id]['short']) }}</span>
                        @elseif ($left !== null)
                            <span class="badge {{ $left <= 5 ? 'badge-wait' : 'badge-ok' }}">Sisa {{ $left }}</span>
                        @else
                            <span class="badge badge-ok">✓ Tersedia</span>
                        @endif
                    </div>
                    <div class="daftar-aksi">
                        @if (! $addon->is_active)
                            <form method="post" action="{{ route('gerai.addon.arsip', $addon) }}">
                                @csrf
                                <button class="btn btn-soft btn-sm" type="submit">Aktifkan</button>
                            </form>
                        @elseif ($addon->is_available && $left === 0)
                            <a class="btn btn-soft btn-sm" href="{{ route('gerai.bahan.index') }}">Isi stok</a>
                        @else
                            <form method="post" action="{{ route('gerai.addon.ketersediaan', $addon) }}">
                                @csrf
                                <button class="btn btn-soft btn-sm" type="submit">{{ $addon->is_available ? 'Tandai habis' : 'Tersedia lagi' }}</button>
                            </form>
                        @endif
                        <a class="btn btn-ghost btn-sm" href="{{ route('gerai.addon.index', ['ubah' => $addon->id]) }}#isian" aria-label="Ubah {{ $addon->name }}">Ubah</a>
                    </div>
                </article>
            @empty
                <div class="empty">Belum ada add-on.</div>
            @endforelse
        </div>

        <div class="sticky-side" id="isian">
            <form method="post" action="{{ $editing ? route('gerai.addon.update', $editing) : route('gerai.addon.store') }}" class="card stack" novalidate>
                @csrf
                @if ($editing)
                    @method('PUT')
                @endif
                <h2>{{ $editing ? 'Ubah '.$editing->name : 'Add-on baru' }}</h2>
                <div class="field">
                    <label for="addon-name">Nama</label>
                    <input id="addon-name" name="name" type="text" maxlength="80" value="{{ old('name', $editing?->name) }}" placeholder="mis. Keju" required>
                    @include('staf.partials.galat', ['name' => 'name'])
                </div>
                <div class="field">
                    <label for="addon-price">Harga tambahan</label>
                    <div class="rp"><input id="addon-price" name="price" type="number" min="0" inputmode="numeric" value="{{ old('price', $editing?->price) }}" placeholder="mis. 5000" required></div>
                    @include('staf.partials.galat', ['name' => 'price'])
                </div>
                @include('staf.partials.resep', ['current' => $editing ? $editing->ingredients->pluck('pivot.quantity', 'id')->all() : []])
                <button class="btn btn-block" type="submit">Simpan</button>
                @if ($editing)
                    <a href="{{ route('gerai.addon.index') }}" class="btn btn-ghost btn-block">Batal</a>
                @endif
            </form>
            @if ($editing?->is_active)
                <form method="post" action="{{ route('gerai.addon.arsip', $editing) }}" data-confirm="Arsipkan {{ $editing->name }}? Pelanggan tidak bisa memilihnya lagi; riwayat pesanan tetap aman.">
                    @csrf
                    <button class="btn btn-ghost btn-block" type="submit">Arsipkan add-on ini</button>
                </form>
            @endif
        </div>
    </div>
@endsection
