@extends('layouts.app')

@section('title', 'Masuk')
@section('area', 'Halaman staf')
@section('main-class', 'wrap-narrow')
@section('footer', 'lengkap')

@section('content')
    <div class="card">
        <h1>Masuk staf</h1>
        <p class="muted">Untuk kasir, penyewa gerai, dan pengelola GMFS. Pelanggan tidak perlu masuk.</p>

        <form method="post" action="{{ route('masuk') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                @error('email')
                    <div class="error-text">{{ $message }}</div>
                @enderror
            </div>
            <div class="field">
                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <button class="btn btn-block btn-lg" type="submit">Masuk</button>
        </form>
    </div>
    <p class="small center"><a href="{{ route('beranda') }}">Kembali ke halaman pelanggan</a></p>
@endsection
