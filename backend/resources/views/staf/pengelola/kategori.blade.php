@extends('layouts.app')

@section('title', 'Kategori menu')
@section('area', 'Dasbor pengelola')

@section('content')
    @include('staf.partials.nav-pengelola')
    <h1>Kategori menu</h1>
    <p class="muted">Daftar kategori bersama yang dipilih gerai saat mengisi menu. Urutan kecil tampil lebih dulu di halaman pelanggan.</p>

    @if ($errors->any())
        <div class="alert alert-err">✕ {{ $errors->first() }}</div>
    @endif

    <div class="layout-menu">
        <div class="card table-wrap">
            <table>
                <thead><tr><th>Kategori</th><th class="num">Urutan</th><th class="num">Menu</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td colspan="2">
                                <form method="post" action="{{ route('pengelola.kategori.update', $category) }}" class="row">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $category->name }}" aria-label="Nama kategori" required style="flex:2">
                                    <input type="number" name="sort_order" value="{{ $category->sort_order }}" min="0" aria-label="Urutan" style="flex:1;max-width:90px">
                                    <button class="btn btn-sm" type="submit">Simpan</button>
                                </form>
                            </td>
                            <td class="num">{{ $category->products_count }}</td>
                            <td>
                                <form method="post" action="{{ route('pengelola.kategori.destroy', $category) }}" data-confirm="Hapus kategori {{ $category->name }}? Menunya menjadi tanpa kategori.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-ghost btn-sm" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">Belum ada kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="post" action="{{ route('pengelola.kategori.store') }}" class="card stack sticky-side">
            @csrf
            <h2>Kategori baru</h2>
            <div class="field"><label for="c-name">Nama</label><input id="c-name" name="name" type="text" placeholder="mis. Minuman" required></div>
            <div class="field"><label for="c-order">Urutan</label><input id="c-order" name="sort_order" type="number" min="0" value="0"></div>
            <button class="btn btn-block" type="submit">Tambah</button>
        </form>
    </div>
@endsection
