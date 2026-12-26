@extends('errors.layout')

@section('code', '429')
@section('title', 'Terlalu banyak percobaan')
@section('message', 'Tunggu sekitar satu menit, lalu coba lagi.')

@section('action')
    <a class="btn" href="{{ url()->previous() }}">Kembali</a>
@endsection
