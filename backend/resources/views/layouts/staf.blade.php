{{--
    Kerangka halaman staf. Tiap peran memegang warna salinan bonnya sendiri, dan
    navigasinya memisahkan transaksi (inti) dari menu dan stok.
--}}
@php
    $role = auth()->user()?->role;
    $copy = ['cashier' => 'kuning', 'tenant_manager' => 'merah', 'operator' => 'biru'][$role] ?? 'putih';
    // Terlihat di semua halaman gerai, supaya pesanan baru tidak terlewat saat mengubah menu.
    $newOrders = $role === 'tenant_manager' ? \App\Models\TenantOrder::query()->visibleTo(auth()->user())->where('status', \App\Models\TenantOrder::STATUS_PAID)->count() : 0;
    $nav = match ($role) {
        'tenant_manager' => [
            'Transaksi' => [
                ['Pesanan masuk'.($newOrders > 0 ? ' ('.$newOrders.')' : ''), route('gerai.index'), 'gerai.index'],
                ['Pendapatan', route('gerai.pendapatan'), 'gerai.pendapatan'],
            ],
            'Menu dan stok' => [
                ['Daftar menu', route('gerai.menu.index'), 'gerai.menu.*'],
                ['Add-on', route('gerai.addon.index'), 'gerai.addon.*'],
                ['Bahan baku', route('gerai.bahan.index'), 'gerai.bahan.*'],
            ],
        ],
        'operator' => [
            'Transaksi' => [
                ['Ringkasan', route('pengelola.index'), 'pengelola.index'],
                ['Bagi hasil', route('pengelola.bagi-hasil'), 'pengelola.bagi-hasil*'],
                ['Riwayat pesanan', route('pengelola.pesanan'), 'pengelola.pesanan*'],
            ],
            'Gerai dan menu' => [
                ['Daftar gerai', route('pengelola.gerai.index'), 'pengelola.gerai.*'],
                ['Menu dan stok', route('pengelola.menu'), 'pengelola.menu'],
                ['Kategori menu', route('pengelola.kategori.index'), 'pengelola.kategori.*'],
            ],
            'Pengguna' => [
                ['Akun staf', route('pengelola.akun.index'), 'pengelola.akun.*'],
            ],
        ],
        default => [],
    };
    // Kelompok atau halaman yang tidak ada di naskah Bab I sampai III (docs/PLAN.md bagian 10b).
    $extra = $nav === [] ? [] : ['Menu dan stok', 'Gerai dan menu', 'Pengguna'];
@endphp

@extends('layouts.app')

@section('body-class', 'rangkap-'.$copy)

@section('content')
    @if ($nav === [])
        @yield('isi')
    @else
        @php($current = collect($nav)->flatten(1)->first(fn (array $link): bool => request()->routeIs($link[2]))[0] ?? 'Menu')
        <div class="staf">
            <details class="side-lipat no-print">
                <summary><span><small>Halaman</small> <strong>{{ $current }}</strong></span><span class="side-buka">Halaman lain</span></summary>
                <nav aria-label="Menu staf">@include('staf.partials.nav')</nav>
            </details>
            <nav class="side" aria-label="Menu staf">@include('staf.partials.nav')</nav>
            <div>@yield('isi')</div>
        </div>
    @endif
@endsection
