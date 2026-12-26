@extends('errors.layout')

@section('code', '419')
@section('title', 'Halaman sudah terlalu lama terbuka')
@section('message', 'Demi keamanan, formulirnya kedaluwarsa dan belum ada yang dikirim. Kembali, lalu coba lagi.')

@section('action')
    <a class="btn" href="{{ url()->previous() }}">Kembali</a>
@endsection
