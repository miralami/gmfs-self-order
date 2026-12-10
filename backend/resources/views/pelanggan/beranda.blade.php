@extends('layouts.app')

@section('title', 'Selamat datang')
@section('main-class', 'wrap-narrow')

@section('content')
    <div class="card stack">
        <h1>Pesan dari beberapa gerai, bayar sekali</h1>
        <p class="muted">Pilih menu dari gerai mana pun di Gajah Mada Food Street dalam satu keranjang. Pesanan diteruskan ke setiap gerai beserta nomor meja Anda setelah pembayaran diterima.</p>

        <ol class="steps">
            <li>Pindai kode QR di meja Anda, atau isi nomor meja di bawah.</li>
            <li>Pilih menu dari satu atau beberapa gerai.</li>
            <li>Bayar dengan QRIS, atau bayar tunai di kasir.</li>
        </ol>
    </div>

    <div class="card">
        <form method="post" action="{{ route('meja.pilih') }}">
            @csrf
            <div class="field">
                <label for="meja">Nomor meja</label>
                <input id="meja" name="meja" type="number" inputmode="numeric" min="1" max="{{ $tableCount }}"
                       value="{{ old('meja', $tableNumber) }}" required autofocus>
                @error('meja')
                    <div class="error-text">{{ $message }}</div>
                @enderror
            </div>
            <button class="btn btn-block" type="submit">Mulai pesan</button>
        </form>
    </div>

    <p class="center small muted" style="text-align:center">
        Petugas kasir, gerai, atau pengelola? <a href="{{ route('masuk') }}">Masuk di sini</a>.
    </p>
@endsection
