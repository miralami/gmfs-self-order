@extends('layouts.app')

@section('title', $changing ? 'Ganti nomor meja' : 'Selamat datang')
@section('body-class', 'kios')
@section('footer', 'lengkap')

@php($phrase = \App\Support\GeraiCount::phrase($tenants->pluck('revenue_share_applies')))

@section('content')
    <div class="hero">
        <div class="hero-text">
            @if ($changing)
                <h1>Ganti nomor meja</h1>
                <p>Pesanan yang sudah dipilih tetap tersimpan.</p>
            @else
                <h1>Pesan dari banyak gerai, bayar sekali.</h1>
                <p>Satu pesanan untuk semua gerai, diantar ke meja Anda.</p>
            @endif
        </div>

        <form method="post" action="{{ route('meja.pilih') }}" class="table-sign" novalidate>
            @csrf
            @if ($changing)
                <input type="hidden" name="ganti" value="1">
            @endif
            <label for="meja">Nomor meja Anda</label>
            <input id="meja" name="meja" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="3" autocomplete="off" placeholder="1–{{ $tableCount }}"
                   value="{{ old('meja', $tableNumber) }}" aria-describedby="meja-bantuan" @error('meja') aria-invalid="true" @enderror>
            <p id="meja-bantuan" @class(['error-text' => $errors->has('meja')])>@error('meja') ✕ {{ $message }} @else Tertulis di papan meja, 1 sampai {{ $tableCount }}. @enderror</p>
            <div class="keypad" hidden>
                @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $digit)
                    <button type="button" data-digit="{{ $digit }}">{{ $digit }}</button>
                @endforeach
                <button type="button" data-digit="hapus">Hapus</button>
                <button type="button" data-digit="0">0</button>
            </div>
            <button class="btn btn-block btn-xl" type="submit">{{ $changing ? 'Simpan nomor meja' : 'Mulai pesan' }}</button>
        </form>

        @if ($changing)
            <p class="hero-steps"><a href="{{ route('menu') }}">‹ Kembali ke menu</a></p>
        @else
            <ol class="steps hero-steps">
                <li>Pilih menu dari satu atau beberapa gerai.</li>
                <li>Bayar dengan QRIS, atau tunai di kasir.</li>
                <li>Tunggu di meja, makanan diantar oleh gerai.</li>
            </ol>
            <section class="directory">
                <h2>{{ ucfirst($phrase) }}</h2>
                <ul>
                    @foreach ($tenants as $tenant)
                        <li>{{ $tenant->name }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    {{-- Di layar bersama daftar ini akan terbaca pelanggan berikutnya. --}}
    @unless (session()->has('perangkat_bersama'))
        @include('pelanggan.partials.pesanan-saya')
    @endunless

    @unless ($changing)
        <p class="small muted">Petugas kasir, penyewa gerai, atau pengelola? <a href="{{ route('masuk') }}">Masuk di sini</a></p>
    @endunless

    <script>
        // Papan angka untuk tablet di lokasi. Tanpa JavaScript, kolomnya tetap bisa diketik.
        (function () {
            var input = document.getElementById('meja');
            var keypad = document.querySelector('.keypad');
            var fresh = true;
            keypad.hidden = false;
            keypad.addEventListener('click', function (event) {
                var digit = event.target.dataset.digit;
                if (digit === undefined) { return; }
                if (digit === 'hapus') {
                    input.value = '';
                } else {
                    input.value = (fresh ? '' : input.value).slice(0, 2) + digit;
                }
                fresh = false;
            });
        })();
    </script>
@endsection
