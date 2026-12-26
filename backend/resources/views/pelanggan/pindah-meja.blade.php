@extends('layouts.app')

@section('title', 'Pindah meja')
@section('main-class', 'wrap-narrow')
@section('body-class', 'kios')

@section('content')
    <h1 class="mt-lg">Pindah ke meja {{ $to }}?</h1>
    <p>Di layar ini masih ada pesanan meja {{ $from }} yang belum dibayar.</p>
    <form method="post" action="{{ route('meja.pilih') }}">
        @csrf
        <input type="hidden" name="meja" value="{{ $to }}">
        <input type="hidden" name="ganti" value="1">
        <button class="btn btn-block btn-xl" type="submit">Pindah, bawa pesanan saya</button>
    </form>
    <form method="post" action="{{ route('meja.pilih') }}" class="mt">
        @csrf
        <input type="hidden" name="meja" value="{{ $to }}">
        <input type="hidden" name="pindai" value="1">
        <button class="btn btn-ghost btn-block btn-xl" type="submit">Mulai pesanan baru di meja {{ $to }}</button>
    </form>
    <p class="center mt"><a href="{{ route('menu') }}">Tetap di meja {{ $from }}</a></p>
@endsection
