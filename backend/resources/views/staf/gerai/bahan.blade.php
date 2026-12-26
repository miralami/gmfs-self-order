@extends('layouts.staf')

@section('title', 'Bahan baku · '.($tenant?->name ?? 'Gerai'))
@section('area', 'Penyewa gerai')

@section('isi')
    <h1>Bahan baku</h1>

    @if ($errors->any())
        <div class="alert alert-err">✕ {{ $errors->first() }}</div>
    @endif

    @php($low = $ingredients->filter(fn ($ingredient) => $ingredient->is_active && $ingredient->isLow()))
    @if ($low->isNotEmpty())
        <div class="alert alert-warn">! Stok menipis: {{ $low->map(fn ($ingredient) => $ingredient->name.' ('.$ingredient->stock.' '.$ingredient->unit.')')->join(', ') }}</div>
    @endif

    <p class="muted">Stok berkurang otomatis saat pesanan dibuat dan kembali kalau pesanan kedaluwarsa tanpa dibayar. Tambah stok saat belanja; pakai hitung ulang kalau jumlah di dapur berbeda.</p>

    <div class="stack">
        <div class="card table-wrap">
            <table class="lipat">
                <thead><tr><th>Bahan</th><th class="num">Stok</th><th class="num">Batas menipis</th><th class="num">Dipakai</th><th>Ubah stok</th></tr></thead>
                <tbody>
                    @forelse ($ingredients as $ingredient)
                        <tr @class(['row-off' => ! $ingredient->is_active])>
                            <td data-l="Bahan">
                                <strong>{{ $ingredient->name }}</strong>
                                <div class="small muted">
                                    {{ $ingredient->unit }}
                                    @if (! $ingredient->is_active) · diarsipkan @endif
                                    · <a href="{{ route('gerai.bahan.riwayat', $ingredient) }}">riwayat</a>
                                </div>
                            </td>
                            <td data-l="Stok" class="num">
                                <strong>{{ number_format($ingredient->stock, 0, ',', '.') }}</strong>
                                @if ($ingredient->is_active && $ingredient->isLow())
                                    <div><span class="badge badge-wait">Menipis</span></div>
                                @endif
                            </td>
                            <td data-l="Batas menipis" class="num">{{ number_format($ingredient->low_stock_threshold, 0, ',', '.') }}</td>
                            <td data-l="Dipakai" class="num">{{ $usage[$ingredient->id] ?? 0 }}</td>
                            <td data-l="Ubah stok">
                                <form method="post" action="{{ route('gerai.bahan.stok', $ingredient) }}" class="row-wrap">
                                    @csrf
                                    <select name="reason" class="input-auto" aria-label="Jenis perubahan">
                                        <option value="restok">Tambah</option>
                                        <option value="koreksi">Hitung ulang (set)</option>
                                    </select>
                                    <input type="number" name="amount" min="0" required class="input-sm" aria-label="Jumlah">
                                    <button class="btn btn-sm" type="submit">Simpan</button>
                                </form>
                                <details class="inline-form">
                                    <summary class="small">Ubah data</summary>
                                    <form method="post" action="{{ route('gerai.bahan.update', $ingredient) }}" class="stack mt">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="name" value="{{ $ingredient->name }}" aria-label="Nama bahan" required>
                                        <input type="number" name="low_stock_threshold" min="0" value="{{ $ingredient->low_stock_threshold }}" aria-label="Batas menipis" required>
                                        <button class="btn btn-sm" type="submit">Simpan</button>
                                    </form>
                                    <form method="post" action="{{ route('gerai.bahan.arsip', $ingredient) }}" class="mt">
                                        @csrf
                                        <button class="btn btn-ghost btn-sm" type="submit">{{ $ingredient->is_active ? 'Arsipkan' : 'Aktifkan' }}</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Belum ada bahan baku.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="post" action="{{ route('gerai.bahan.store') }}" class="card stack narrow">
            @csrf
            <h2>Bahan baru</h2>
            <div class="field">
                <label for="bahan-name">Nama</label>
                <input id="bahan-name" name="name" type="text" value="{{ old('name') }}" placeholder="mis. Keju lembar" required>
            </div>
            <div class="field">
                <label for="bahan-unit">Satuan</label>
                <select id="bahan-unit" name="unit">
                    @foreach ($units as $unit)
                        <option value="{{ $unit }}" @selected(old('unit') === $unit)>{{ $unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row">
                <div class="field grow">
                    <label for="bahan-stock">Stok awal</label>
                    <input id="bahan-stock" name="stock" type="number" min="0" value="{{ old('stock', 0) }}" required>
                </div>
                <div class="field grow">
                    <label for="bahan-low">Batas menipis</label>
                    <input id="bahan-low" name="low_stock_threshold" type="number" min="0" value="{{ old('low_stock_threshold', 0) }}" required>
                </div>
            </div>
            <button class="btn btn-block" type="submit">Tambah bahan</button>
        </form>
    </div>
@endsection
