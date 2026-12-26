@extends('layouts.staf')

@section('title', 'Kategori menu')
@section('area', 'Pengelola')

@section('isi')
    <h1>Kategori menu</h1>
    <p class="muted">Dipilih gerai saat mengisi menu. Urutan 1 tampil paling depan di layar pelanggan.</p>

    @if ($errors->any())
        <div class="alert alert-err" role="alert">✕ {{ $errors->first() }}</div>
    @endif

    <div class="layout-menu">
        <div class="daftar">
            @forelse ($categories as $category)
                <article class="daftar-baris daftar-baris-isian">
                    <form method="post" action="{{ route('pengelola.kategori.update', $category) }}" class="filter">
                        @csrf
                        @method('PUT')
                        <div class="field grow"><label for="k-{{ $category->id }}">Nama, {{ $category->products_count }} menu</label><input id="k-{{ $category->id }}" type="text" name="name" maxlength="60" value="{{ $category->name }}" required></div>
                        <div class="field stok-jumlah"><label for="u-{{ $category->id }}">Urutan</label><input id="u-{{ $category->id }}" type="number" name="sort_order" value="{{ $category->sort_order }}" min="0"></div>
                        <button class="btn btn-soft" type="submit">Simpan</button>
                    </form>
                    <details class="inline-form">
                        <summary>Hapus {{ $category->name }}</summary>
                        <form method="post" action="{{ route('pengelola.kategori.destroy', $category) }}" class="filter" data-confirm="Hapus kategori {{ $category->name }}? Ini tidak bisa dibatalkan." data-confirm-ok="Ya, hapus">
                            @csrf
                            @method('DELETE')
                            @if ($category->products_count > 0)
                                <div class="field grow">
                                    <label for="g-{{ $category->id }}">Pindahkan {{ $category->products_count }} menunya ke</label>
                                    <select id="g-{{ $category->id }}" name="pengganti" required>
                                        <option value="">Pilih kategori</option>
                                        @foreach ($categories->except($category->id) as $other)
                                            <option value="{{ $other->id }}">{{ $other->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <button class="btn btn-ghost" type="submit">Hapus kategori</button>
                        </form>
                    </details>
                </article>
            @empty
                <div class="empty">Belum ada kategori.</div>
            @endforelse
        </div>

        <form method="post" action="{{ route('pengelola.kategori.store') }}" class="card stack sticky-side">
            @csrf
            <h2>Kategori baru</h2>
            <div class="field"><label for="c-name">Nama</label><input id="c-name" name="name" type="text" maxlength="60" value="{{ old('name') }}" placeholder="mis. Minuman" required>@include('staf.partials.galat', ['name' => 'name'])</div>
            <div class="field"><label for="c-order">Urutan (kosong = paling akhir)</label><input id="c-order" name="sort_order" type="number" min="0" value="{{ old('sort_order') }}"></div>
            <button class="btn btn-block" type="submit">Tambah</button>
        </form>
    </div>
@endsection
