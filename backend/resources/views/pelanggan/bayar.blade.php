@extends('layouts.app')

@section('title', 'Pembayaran')
@section('main-class', 'wrap-narrow')

@section('topbar')
    <a class="pill" href="{{ route('menu') }}">‹ Kembali ke menu</a>
@endsection

@section('content')
    <h1>Periksa pesanan</h1>

    <div class="card">
        <p>
            Meja <strong>{{ $tableNumber }}</strong> · Anda memesan dari
            <strong>{{ count($cart['groups']) }} gerai</strong>:
            {{ collect($cart['groups'])->pluck('tenant_name')->join(', ', ' dan ') }}.
            Setiap gerai menerima pesanannya sendiri setelah pembayaran diterima.
        </p>
        @include('pelanggan.partials.keranjang', ['editable' => false])
    </div>

    <form method="post" action="{{ route('pesanan.buat') }}" class="card">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <h2>Cara bayar</h2>
        <div class="choice">
            <label>
                <input type="radio" name="metode" value="qris" @checked(old('metode', 'qris') === 'qris')>
                <span>
                    <strong>QRIS</strong>
                    <span class="small muted">Pindai kode QR dengan aplikasi bank atau dompet digital. Bayar dalam {{ $qrisMinutes }} menit. Tidak perlu ke kasir.</span>
                </span>
            </label>
            <label>
                <input type="radio" name="metode" value="cash" @checked(old('metode') === 'cash')>
                <span>
                    <strong>Tunai di kasir</strong>
                    <span class="small muted">Tunjukkan kode pesanan ke kasir dan bayar dalam {{ $cashMinutes }} menit. Kasir mengonfirmasi, lalu pesanan diteruskan ke gerai.</span>
                </span>
            </label>
        </div>
        @error('metode')
            <div class="error-text">{{ $message }}</div>
        @enderror

        <button class="btn btn-block btn-accent" type="submit" style="margin-top:1rem">
            Pesan dan bayar @rupiah($cart['grand_total'])
        </button>
    </form>
@endsection
