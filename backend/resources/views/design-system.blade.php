@extends('layouts.app')

@section('title', 'Design system')
@section('area', 'Design system')

@php
    $colors = [
        'Dasar' => ['--ink' => 'Teks dan garis utama', '--muted' => 'Teks pendukung', '--line-strong' => 'Tepi yang bisa disentuh', '--line' => 'Pemisah', '--bg' => 'Latar halaman', '--surface' => 'Kartu', '--wood' => 'Latar gambar menu'],
        'Aksi pelanggan' => ['--brand' => 'Tombol utama, merah GMFS', '--brand-dark' => 'Tombol disentuh', '--brand-soft' => 'Pilihan terpilih'],
        'Status' => ['--ok-bg' => 'Lunas, tersedia', '--warn-bg' => 'Menunggu, menipis', '--err-bg' => 'Gagal, perlu diperbaiki', '--info-bg' => 'Diteruskan ke gerai'],
    ];
    $sizes = ['--text-3xl' => 'Judul awal dan kode', '--text-2xl' => 'Judul halaman, nama gerai', '--text-xl' => 'Judul bagian, total', '--text-lg' => 'Nama gerai di daftar, tombol besar', '--text-md' => 'Teks badan, 18px', '--text-sm' => 'Teks terkecil, 16px'];
    $spaces = ['--space-1', '--space-2', '--space-3', '--space-4', '--space-5', '--space-6', '--space-7'];
    $roles = ['putih' => 'Pelanggan', 'kuning' => 'Kasir', 'merah' => 'Penyewa gerai', 'biru' => 'Pengelola'];
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Design system GMFS</h1>
            <p>Contoh hidup dari <code>public/css/app.css</code>. Semua halaman memakai token dan komponen di sini.</p>
        </div>
    </div>

    <h2>Warna</h2>
    @foreach ($colors as $group => $tokens)
        <h3 class="mt">{{ $group }}</h3>
        <div class="ds-swatches">
            @foreach ($tokens as $token => $use)
                <div class="ds-swatch"><span data-token="{{ $token }}"></span><strong>{{ $token }}</strong><small>{{ $use }}</small></div>
            @endforeach
        </div>
    @endforeach

    <h3 class="mt">Salinan bon per peran</h3>
    <div class="orders">
        @foreach ($roles as $copy => $role)
            <div class="rangkap-{{ $copy }}">
                <article class="order">
                    <div class="order-top">
                        <div><div class="order-code">{{ $role }}</div><div>rangkap-{{ $copy }}</div></div>
                        <div class="table-no"><small>Meja</small><b>12</b></div>
                    </div>
                    <div class="order-foot"><span>Rp 58.000</span><button class="btn" type="button">Aksi utama</button></div>
                </article>
            </div>
        @endforeach
    </div>

    <h2 class="mt-lg">Huruf</h2>
    <div class="card">
        @foreach ($sizes as $token => $use)
            <p class="ds-type" data-size="{{ $token }}">Bakso Urat Rp 28.000 <small>{{ $token }}: {{ $use }}</small></p>
        @endforeach
    </div>

    <h2 class="mt-lg">Jarak</h2>
    <div class="card">
        @foreach ($spaces as $token)
            <div class="row pair"><span class="ds-space" data-width="{{ $token }}"></span><span>{{ $token }}</span></div>
        @endforeach
    </div>

    <h2 class="mt-lg">Tombol</h2>
    <div class="card row-wrap">
        <button class="btn btn-xl" type="button">Lanjut ke pembayaran</button>
        <button class="btn" type="button">Utama</button>
        <button class="btn btn-ghost" type="button">Kedua</button>
        <button class="btn" type="button" disabled>Nonaktif</button>
        <button class="btn btn-step" type="button" aria-label="Tambah">+</button>
        <button class="link-btn" type="button">Tautan</button>
    </div>

    <h2 class="mt-lg">Status dan pesan</h2>
    <div class="card stack">
        <div class="row-wrap">
            <span class="badge badge-ok">✓ Lunas</span>
            <span class="badge badge-wait">Menunggu pembayaran</span>
            <span class="badge badge-info">Diteruskan ke gerai</span>
            <span class="badge badge-off">✕ Habis</span>
            <span class="badge badge-err">! Sisa 2 menit</span>
            <span class="stamp">LUNAS</span>
            @include('staf.partials.tambahan')
        </div>
        <div class="alert alert-ok">✓ Pembayaran dikonfirmasi.</div>
        <div class="alert alert-warn">! Stok keju menipis.</div>
        <div class="alert alert-err">✕ Menu ini sedang habis.</div>
        <div class="empty">Belum ada pesanan. Keadaan kosong selalu menjelaskan apa yang akan muncul.</div>
    </div>

    <h2 class="mt-lg">Ubin menu dan baris daftar</h2>
    <div class="tiles">
        <span class="tile"><span class="tile-pic">@include('pelanggan.partials.gambar', ['name' => 'Ayam Geprek'])</span><span class="tile-text"><span class="tile-name">Ayam Geprek</span><span class="tile-price">Rp 27.000</span></span><span class="tile-add"><span class="tile-tambah">+</span></span></span>
        <span class="tile tile-off"><span class="tile-pic">@include('pelanggan.partials.gambar', ['name' => 'Kebab Keju'])</span><span class="tile-text"><span class="tile-name">Kebab Keju</span><span class="tile-price">Rp 40.000</span><span class="badge badge-off">✕ Habis</span></span></span>
    </div>
    <div class="daftar mt">
        <div class="daftar-baris"><div class="daftar-isi"><div><strong class="daftar-nama">Kentang Goreng</strong><div>Rp 22.000</div></div></div><div class="daftar-status"><span class="badge badge-ok">Sisa 20 porsi</span></div><div class="daftar-aksi"><button class="btn btn-soft btn-sm" type="button">Tandai habis</button><button class="btn btn-ghost btn-sm" type="button">Ubah</button></div></div>
    </div>

    <h2 class="mt-lg">Isian</h2>
    <div class="card narrow">
        <div class="field"><label for="ds-nama">Nama menu</label><input id="ds-nama" type="text" value="Bakso Urat"></div>
        <div class="field"><label for="ds-harga">Harga (rupiah)</label><input id="ds-harga" type="number" value="28000"><div class="error-text">Contoh pesan galat di bawah isian.</div></div>
    </div>

    <h2 class="mt-lg">Bon</h2>
    <div class="narrow">
        <div class="bon"><div class="bon-kertas">
            <div class="bon-head"><h2>Pesanan Anda</h2><strong>Meja 12</strong></div>
            <div class="cart-group"><div class="row"><h3>Bakso Urat</h3><strong>Rp 28.000</strong></div></div>
            <div class="cart-group"><div class="row"><h3>Bar GMFS</h3><strong>Rp 10.000</strong></div></div>
            <div class="total-row"><span>Total</span><span>Rp 38.000</span></div>
        </div></div>
    </div>

    <script>
        // Nilai contoh dibaca dari token, jadi halaman ini tidak bisa berbeda dari CSS-nya.
        document.querySelectorAll('[data-token]').forEach(function (box) { box.style.background = 'var(' + box.dataset.token + ')'; });
        document.querySelectorAll('[data-size]').forEach(function (line) { line.style.fontSize = 'var(' + line.dataset.size + ')'; });
        document.querySelectorAll('[data-width]').forEach(function (bar) { bar.style.width = 'var(' + bar.dataset.width + ')'; });
    </script>
@endsection
