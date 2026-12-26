@extends('layouts.staf')

@section('title', 'Add-on · '.($tenant?->name ?? 'Gerai'))
@section('area', 'Penyewa gerai')

@section('isi')
    <h1>Add-on</h1>
    <p class="muted">Pilihan tambahan untuk menu, misalnya keju atau telur. Add-on yang habis tidak bisa dipilih, tetapi menunya tetap bisa dipesan.</p>

    @if ($errors->any())
        <div class="alert alert-err">✕ {{ $errors->first() }}</div>
    @endif

    <div class="layout-menu">
        <div class="card table-wrap">
            <table class="lipat">
                <thead><tr><th>Add-on</th><th class="num">Harga</th><th>Resep</th><th>Dipakai di</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($addons as $addon)
                        @php($left = $portions[$addon->id]['portions'] ?? null)
                        <tr @class(['row-off' => ! $addon->is_active])>
                            <td data-l="Add-on"><strong>{{ $addon->name }}</strong></td>
                            <td data-l="Harga" class="num">@rupiah($addon->price)</td>
                            <td data-l="Resep" class="small">
                                @forelse ($addon->ingredients as $ingredient)
                                    {{ $ingredient->pivot->quantity }} {{ $ingredient->unit }} {{ $ingredient->name }}@if (! $loop->last), @endif
                                @empty
                                    <span class="muted">tanpa stok</span>
                                @endforelse
                            </td>
                            <td data-l="Dipakai di" class="small">{{ $addon->products->pluck('name')->join(', ') ?: '-' }}</td>
                            <td data-l="Status">
                                @if (! $addon->is_active)
                                    <span class="badge badge-off">Diarsipkan</span>
                                @elseif (! $addon->is_available || $left === 0)
                                    <span class="badge badge-off">✕ Habis</span>
                                @elseif ($left !== null)
                                    <span class="badge {{ $left <= 5 ? 'badge-wait' : 'badge-ok' }}">Sisa {{ $left }}</span>
                                @else
                                    <span class="badge badge-ok">✓ Tersedia</span>
                                @endif
                            </td>
                            <td data-l="Aksi">
                                <div class="row-wrap">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('gerai.addon.index', ['ubah' => $addon->id]) }}">Ubah</a>
                                    @if ($addon->is_active)
                                        <form method="post" action="{{ route('gerai.addon.ketersediaan', $addon) }}">
                                            @csrf
                                            <button class="btn btn-soft btn-sm" type="submit">{{ $addon->is_available ? 'Tandai habis' : 'Tersedia lagi' }}</button>
                                        </form>
                                    @endif
                                    <form method="post" action="{{ route('gerai.addon.arsip', $addon) }}">
                                        @csrf
                                        <button class="btn btn-ghost btn-sm" type="submit">{{ $addon->is_active ? 'Arsipkan' : 'Aktifkan' }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada add-on.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="post" action="{{ $editing ? route('gerai.addon.update', $editing) : route('gerai.addon.store') }}" class="card stack sticky-side">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <h2>{{ $editing ? 'Ubah '.$editing->name : 'Add-on baru' }}</h2>
            <div class="field">
                <label for="addon-name">Nama</label>
                <input id="addon-name" name="name" type="text" value="{{ old('name', $editing?->name) }}" placeholder="mis. Keju" required>
            </div>
            <div class="field">
                <label for="addon-price">Harga tambahan (rupiah)</label>
                <input id="addon-price" name="price" type="number" min="0" inputmode="numeric" value="{{ old('price', $editing?->price) }}" required>
            </div>
            @include('staf.partials.resep', ['current' => $editing ? $editing->ingredients->pluck('pivot.quantity', 'id')->all() : []])
            <button class="btn btn-block" type="submit">Simpan</button>
            @if ($editing)
                <a href="{{ route('gerai.addon.index') }}" class="small">Batal</a>
            @endif
        </form>
    </div>
@endsection
