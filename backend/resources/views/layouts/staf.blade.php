{{--
    Kerangka halaman staf. Tiap peran memegang warna salinan bonnya sendiri, dan
    navigasinya memisahkan transaksi (inti) dari menu dan stok.
--}}
@php
    $role = auth()->user()?->role;
    $copy = ['cashier' => 'kuning', 'tenant_manager' => 'merah', 'operator' => 'biru'][$role] ?? 'putih';
    $nav = match ($role) {
        'tenant_manager' => [
            'Transaksi' => [
                ['Pesanan masuk', route('gerai.index'), 'gerai.index'],
                ['Pendapatan', route('gerai.index').'#pendapatan', null],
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
                ['Bagi hasil', route('pengelola.bagi-hasil'), 'pengelola.bagi-hasil'],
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
    $extra = ['Menu dan stok', 'Gerai dan menu', 'Pengguna'];
@endphp

@extends('layouts.app')

@section('body-class', 'rangkap-'.$copy)

@section('content')
    @if ($nav === [])
        @yield('isi')
    @else
        <div class="staf">
            <nav class="side" aria-label="Menu staf">
                @foreach ($nav as $group => $links)
                    <div class="side-group">
                        <p class="side-title">{{ $group }}@if (in_array($group, $extra, true)) @include('staf.partials.tambahan')@endif</p>
                        <div class="side-links">
                            @foreach ($links as [$label, $url, $pattern])
                                @php($active = $pattern !== null && request()->routeIs($pattern))
                                <a href="{{ $url }}" @class(['on' => $active]) @if ($active) aria-current="page" @endif>{{ $label }}</a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>
            <div>@yield('isi')</div>
        </div>
    @endif
@endsection
