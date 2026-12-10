@extends('layouts.app')

@section('title', 'Riwayat '.$ingredient->name)
@section('area', 'Dasbor gerai')

@section('content')
    <h1>{{ $tenant?->name }}</h1>
    @include('staf.partials.nav-gerai')

    <a href="{{ route('gerai.bahan.index') }}">‹ Kembali ke bahan baku</a>
    <h2 style="margin-top:.5rem">Riwayat stok {{ $ingredient->name }}</h2>
    <p class="muted">Stok sekarang: <strong>{{ number_format($ingredient->stock, 0, ',', '.') }} {{ $ingredient->unit }}</strong></p>

    @php($labels = ['pesanan' => 'Dipakai pesanan', 'batal' => 'Kembali (pesanan kedaluwarsa)', 'restok' => 'Tambah stok', 'koreksi' => 'Hitung ulang'])

    <div class="card table-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Jenis</th><th class="num">Perubahan</th><th class="num">Stok setelah</th><th>Oleh</th><th>Catatan</th></tr></thead>
            <tbody>
                @forelse ($movements as $movement)
                    <tr>
                        <td>{{ $movement->created_at->translatedFormat('j M') }} @jam($movement->created_at)</td>
                        <td>{{ $labels[$movement->reason] ?? $movement->reason }}</td>
                        <td class="num">{{ $movement->change > 0 ? '+' : '' }}{{ number_format($movement->change, 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($movement->stock_after, 0, ',', '.') }}</td>
                        <td>{{ $movement->user?->name ?? 'Sistem' }}</td>
                        <td class="small">{{ $movement->note }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada perubahan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('staf.partials.halaman', ['paginator' => $movements])
@endsection
