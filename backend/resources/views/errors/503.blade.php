@extends('errors.layout')

@section('code', '503')
@section('title', 'Sistem sedang diperbarui')
@section('message', 'Coba lagi beberapa menit lagi. Sementara itu, pesan langsung di gerai.')

@section('action')
    <a class="btn" href="{{ url('/') }}">Ke halaman awal</a>
@endsection
