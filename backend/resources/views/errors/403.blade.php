@extends('errors.layout')

@section('code', '403')
@section('title', 'Halaman ini bukan untuk akun Anda')
@section('message', $exception->getMessage() === 'Akun ini sudah dinonaktifkan pengelola.' ? 'Akun ini sudah dinonaktifkan. Hubungi pengelola GMFS.' : 'Setiap peran hanya bisa membuka halamannya sendiri. Masuk dengan akun yang sesuai.')

@section('action')
    <a class="btn" href="{{ url('/masuk') }}">Ke halaman saya</a>
@endsection
