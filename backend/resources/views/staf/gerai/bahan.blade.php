@extends('layouts.staf')

@section('title', 'Bahan baku · '.($tenant?->name ?? 'Gerai'))
@section('area', 'Penyewa gerai')

@php($number = fn (int $value): string => number_format($value, 0, ',', '.'))
@php($active = $ingredients->where('is_active', true))
@php($out = $active->where('stock', 0))
@php($low = $active->filter(fn ($ingredient) => $ingredient->isLow() && $ingredient->stock > 0))

@section('isi')
    <h1>Bahan baku</h1>
    <p class="muted">Stok berkurang saat pesanan dibuat, dan kembali kalau pesanan itu tidak jadi dibayar.</p>

    @if ($errors->any())
        <div class="alert alert-err" role="alert">✕ {{ $errors->first() }}</div>
    @endif
    @if ($out->isNotEmpty())
        <div class="alert alert-err">✕ Habis: {{ $out->pluck('name')->join(', ') }}. Menu yang memakainya tidak bisa dipesan.</div>
    @endif
    @if ($low->isNotEmpty())
        <div class="alert alert-warn">! Menipis: {{ $low->map(fn ($ingredient) => $ingredient->name.' ('.$number($ingredient->stock).' '.$ingredient->unit.')')->join(', ') }}</div>
    @endif

    <div class="layout-menu">
        <div class="daftar">
            @forelse ($ingredients as $ingredient)
                @php($uses = $usage[$ingredient->id] ?? 0)
                <article @class(['daftar-baris', 'daftar-baris-stok', 'daftar-mati' => ! $ingredient->is_active])>
                    <div class="daftar-isi">
                        <div>
                            <strong class="daftar-nama">{{ $ingredient->name }}</strong>
                            <div class="small muted">{{ $uses === 0 ? 'Belum dipakai di resep' : 'Dipakai di '.$uses.' menu dan add-on' }}. Dianggap menipis mulai {{ $number($ingredient->low_stock_threshold) }} {{ $ingredient->unit }}.</div>
                        </div>
                    </div>
                    <div class="daftar-status">
                        <span class="big nowrap">{{ $number($ingredient->stock) }} {{ $ingredient->unit }}</span>
                        @if (! $ingredient->is_active)
                            <span class="badge badge-off">Diarsipkan</span>
                        @elseif ($ingredient->stock === 0)
                            <span class="badge badge-err">✕ Habis</span>
                        @elseif ($ingredient->isLow())
                            <span class="badge badge-wait">! Menipis</span>
                        @endif
                    </div>
                    <div class="daftar-kaki">
                        @if ($ingredient->is_active)
                            <details class="inline-form">
                                <summary>Ubah stok</summary>
                                <form method="post" action="{{ route('gerai.bahan.stok', $ingredient) }}" class="filter stok"
                              data-stok="{{ $ingredient->stock }}" data-nama="{{ $ingredient->name }}" data-satuan="{{ $ingredient->unit }}">
                            @csrf
                            <div class="field grow">
                                <label for="cara-{{ $ingredient->id }}">Ubah</label>
                                <select id="cara-{{ $ingredient->id }}" name="reason">
                                    <option value="restok">Tambah stok</option>
                                    <option value="koreksi">Hitung ulang</option>
                                </select>
                            </div>
                            <div class="field stok-jumlah">
                                <label for="jumlah-{{ $ingredient->id }}"><span data-label-jumlah>Tambah berapa</span> ({{ $ingredient->unit }})</label>
                                <input id="jumlah-{{ $ingredient->id }}" type="number" name="amount" min="0" inputmode="numeric" required>
                            </div>
                            <button class="btn" type="submit">Simpan</button>
                        </form>
                            </details>
                        @endif
                        <a href="{{ route('gerai.bahan.riwayat', $ingredient) }}">Riwayat stok</a>
                        <details class="inline-form">
                            <summary>Ubah nama dan batas</summary>
                            <form method="post" action="{{ route('gerai.bahan.update', $ingredient) }}" class="filter">
                                @csrf
                                @method('PUT')
                                <div class="field grow"><label for="nama-{{ $ingredient->id }}">Nama bahan</label><input id="nama-{{ $ingredient->id }}" type="text" name="name" maxlength="80" value="{{ $ingredient->name }}" required></div>
                                <div class="field grow"><label for="batas-{{ $ingredient->id }}">Menipis mulai ({{ $ingredient->unit }})</label><input id="batas-{{ $ingredient->id }}" type="number" name="low_stock_threshold" min="0" value="{{ $ingredient->low_stock_threshold }}" required></div>
                                <button class="btn" type="submit">Simpan</button>
                            </form>
                            <form method="post" action="{{ route('gerai.bahan.arsip', $ingredient) }}" class="mt" @if ($ingredient->is_active) data-confirm="Arsipkan {{ $ingredient->name }}? Menu yang memakainya ikut habis sampai bahan ini diaktifkan lagi." @endif>
                                @csrf
                                <button class="btn btn-ghost btn-sm" type="submit">{{ $ingredient->is_active ? 'Arsipkan bahan ini' : 'Aktifkan lagi' }}</button>
                            </form>
                        </details>
                    </div>
                </article>
            @empty
                <div class="empty">Belum ada bahan baku. Menu tanpa resep tidak dibatasi stok.</div>
            @endforelse
        </div>

        <form method="post" action="{{ route('gerai.bahan.store') }}" class="card stack sticky-side">
            @csrf
            <h2>Bahan baru</h2>
            <div class="field">
                <label for="bahan-name">Nama</label>
                <input id="bahan-name" name="name" type="text" maxlength="80" value="{{ old('name') }}" placeholder="mis. Keju lembar" required>
                @include('staf.partials.galat', ['name' => 'name'])
            </div>
            <div class="field">
                <label for="bahan-unit">Satuan</label>
                <select id="bahan-unit" name="unit">
                    @foreach ($units as $unit)
                        <option value="{{ $unit }}" @selected(old('unit') === $unit)>{{ $unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="bahan-stock">Stok sekarang</label>
                <input id="bahan-stock" name="stock" type="number" min="0" value="{{ old('stock', 0) }}" required>
                @include('staf.partials.galat', ['name' => 'stock'])
            </div>
            <div class="field">
                <label for="bahan-low">Beri tahu kalau tinggal</label>
                <input id="bahan-low" name="low_stock_threshold" type="number" min="0" value="{{ old('low_stock_threshold', 0) }}" required>
                @include('staf.partials.galat', ['name' => 'low_stock_threshold'])
            </div>
            <button class="btn btn-block" type="submit">Tambah bahan</button>
        </form>
    </div>

    <script>
        // Isiannya berganti arti: "Tambah stok" menambah, "Hitung ulang" menyebut jumlah sebenarnya.
        document.querySelectorAll('form[data-stok]').forEach(function (form) {
            form.elements.reason.addEventListener('change', function () {
                form.querySelector('[data-label-jumlah]').textContent = form.elements.reason.value === 'koreksi' ? 'Jumlah sebenarnya' : 'Tambah berapa';
            });
        });
    </script>
@endsection
