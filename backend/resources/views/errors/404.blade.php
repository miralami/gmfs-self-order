@extends('errors.layout')

@section('code', '404')
@section('title', 'Halaman tidak ditemukan')
@section('message', request()->is('meja/*') ? 'Nomor meja ini tidak dikenal. Periksa angka di papan meja, lalu isi di halaman awal.' : 'Alamatnya mungkin salah, atau menu dan pesanan ini sudah tidak tersedia.')

@section('action')
    {{-- /masuk mengantar staf yang sudah masuk ke halamannya sendiri. --}}
    @if (request()->is('kasir*', 'gerai*', 'pengelola*'))
        <a class="btn" href="{{ url('/masuk') }}">Ke halaman saya</a>
    @else
        <a class="btn" href="{{ url('/') }}">Ke halaman awal</a>
    @endif
@endsection
