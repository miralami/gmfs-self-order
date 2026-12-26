@extends('errors.layout')

@section('code', '413')
@section('title', 'Berkasnya terlalu besar')
@section('message', 'Foto yang dikirim melebihi batas. Kembali, lalu pilih foto yang lebih kecil dari 2 MB.')

@section('action')
    <a class="btn" href="{{ url()->previous() }}">Kembali</a>
@endsection
