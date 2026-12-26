@extends('layouts.app')

@section('title', 'Pembayaran')
@section('body-class', 'kios')

@section('topbar')
    <span class="pill">Meja {{ $tableNumber }}</span>
@endsection

@section('content')
    <div data-live-region="tinjau">
    <div class="kios-head">
        <a class="btn btn-ghost btn-back" href="{{ route('menu') }}" aria-label="Kembali ke menu">‹</a>
        <div>
            <h1>Periksa, lalu bayar</h1>
            <p class="muted mb-0">Anda memesan dari <strong>{{ $cart['gerai_phrase'] }}</strong>. Setelah lunas, masing-masing menerima pesanannya beserta nomor meja {{ $tableNumber }}.</p>
        </div>
    </div>

    <div class="review">
        <div class="bon" id="keranjang">
            <div class="bon-kertas">
                <div class="bon-head">
                    <h2>{{ $cart['count'] }} item</h2>
                    <strong>Meja {{ $tableNumber }}</strong>
                </div>
                @include('pelanggan.partials.keranjang')
            </div>
        </div>

        <form method="post" action="{{ route('pesanan.buat') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="review-total"><span>Total</span><span data-count="total">@rupiah($cart['grand_total'])</span></div>

            <h2>Mau bayar dengan apa?</h2>
            @error('metode')
                <div class="alert alert-err" role="alert">✕ {{ $message }}</div>
            @enderror
            <div class="pay-cards">
                <button class="pay-card" type="submit" name="metode" value="qris">
                    <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M8 8h18v18H8zM38 8h18v18H38zM8 38h18v18H8z"/><path d="M16 16h2v2h-2zM46 16h2v2h-2zM16 46h2v2h-2zM38 38h7v7M56 38v8M38 56h6M52 56h4v-3"/></svg>
                    <strong>QRIS</strong>
                    <span>Pindai dari ponsel, tanpa ke kasir. Berlaku {{ $qrisMinutes }} menit.</span>
                </button>
                <button class="pay-card" type="submit" name="metode" value="cash">
                    <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M6 18h52v28H6z"/><circle cx="32" cy="32" r="7"/><path d="M14 26v12M50 26v12"/></svg>
                    <strong>Tunai di kasir</strong>
                    <span>Tunjukkan kode pesanan ke kasir. Berlaku {{ $cashMinutes }} menit.</span>
                </button>
            </div>
        </form>
    </div>
    </div>
@endsection
