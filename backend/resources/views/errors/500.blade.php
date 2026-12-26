@extends('errors.layout')

@section('code', '500')
@section('title', 'Ada gangguan di sistem')
@section('message', 'Coba muat ulang halaman ini. Kalau Anda sudah membayar, jangan bayar lagi: tunjukkan kode pesanan ke kasir.')

@section('action')
    <a class="btn" href="{{ url('/') }}">Ke halaman awal</a>
@endsection
