@extends('layouts.app')

@section('title', 'Pembayaran')
@section('body-class', 'kios has-action-bar has-pay-bar')

@section('topbar')
    <span class="pill pill-plain">Meja {{ $tableNumber }}</span>
@endsection

@section('content')
    <div class="kios-head">
        <a class="btn btn-ghost btn-back" href="{{ route('menu') }}" aria-label="Kembali ke menu">‹</a>
        <div>
            <h1>Periksa, lalu bayar</h1>
            <p class="muted mb-0">Diantar ke <strong>meja {{ $tableNumber }}</strong> setelah lunas.</p>
        </div>
    </div>

    <div class="review">
        <div class="bon" id="keranjang" data-live-region="tinjau">
            <div class="bon-kertas">
                <div class="bon-head">
                    <h2>{{ $cart['count'] }} item</h2>
                    <span>{{ $cart['gerai_phrase'] }}</span>
                </div>
                @include('pelanggan.partials.keranjang')
                <div class="total-row"><span>Total</span><span data-count="total">@rupiah($cart['grand_total'])</span></div>
            </div>
        </div>

        <form method="post" action="{{ route('pesanan.buat') }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            {{-- Pilihan cara bayar ikut menempel di dasar layar, supaya terlihat walau pesanannya panjang. --}}
            <div class="action-bar">
            <fieldset class="pay-cards">
                <legend>Mau bayar dengan apa?</legend>
                <label class="pay-card">
                    <input type="radio" name="metode" value="qris">
                    <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M8 8h18v18H8zM38 8h18v18H38zM8 38h18v18H8z"/><path d="M16 16h2v2h-2zM46 16h2v2h-2zM16 46h2v2h-2zM38 38h7v7M56 38v8M38 56h6M52 56h4v-3"/></svg>
                    <span><strong>QRIS</strong> <span class="pay-info">Pindai dari ponsel, tanpa ke kasir. Berlaku {{ $qrisMinutes }} menit.</span></span>
                </label>
                <label class="pay-card">
                    <input type="radio" name="metode" value="cash">
                    <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M6 18h52v28H6z"/><circle cx="32" cy="32" r="7"/><path d="M14 26v12M50 26v12"/></svg>
                    <span><strong>Tunai<span class="pay-info-in"> di kasir</span></strong> <span class="pay-info">Tunjukkan kode pesanan ke kasir. Berlaku {{ $cashMinutes }} menit.</span></span>
                </label>
            </fieldset>
                @error('metode')
                    <div class="alert alert-err" role="alert">✕ {{ $message }}</div>
                @enderror
                <div class="alert alert-err" role="alert" data-pilih-dulu hidden>✕ Pilih dulu: QRIS atau tunai di kasir.</div>
                <button class="btn btn-block btn-xl" type="submit">Buat pesanan <span data-live-region="total">@rupiah($cart['grand_total'])</span></button>
            </div>
        </form>
    </div>

    <script>
        // Tanpa JavaScript, server yang mengingatkan kalau cara bayarnya belum dipilih.
        (function () {
            var form = document.querySelector('form[action$="/pesanan"]');
            var notice = form.querySelector('[data-pilih-dulu]');
            form.addEventListener('submit', function (event) {
                if (!form.querySelector('input[name=metode]:checked')) {
                    event.preventDefault();
                    notice.hidden = false;
                    form.querySelector('input[name=metode]').focus();
                }
            });
            form.addEventListener('change', function () { notice.hidden = true; });
        })();
    </script>
@endsection
