@extends('layouts.app')

@section('title', 'Selamat datang')
@section('body-class', 'kios')

@php($phrase = \App\Support\GeraiCount::phrase($tenants->pluck('revenue_share_applies')))

@section('content')
    <div class="hero">
        <div>
            <h1>Pesan dari banyak gerai, bayar sekali.</h1>
            <p>Pilih menu dari {{ $phrase }} di Gajah Mada Food Street dalam satu keranjang. Setelah lunas, pesanan diteruskan ke setiap gerai beserta nomor meja Anda.</p>
            <ol class="steps mt">
                <li>Pindai kode QR di meja, atau isi nomor meja di halaman ini.</li>
                <li>Pilih menu dari satu atau beberapa gerai.</li>
                <li>Bayar dengan QRIS, atau tunai di kasir.</li>
                <li>Tunggu di meja. Makanan diantar oleh gerai.</li>
            </ol>
        </div>

        <form method="post" action="{{ route('meja.pilih') }}" class="table-sign">
            @csrf
            <label for="meja">Nomor meja Anda</label>
            <input id="meja" name="meja" type="number" inputmode="numeric" min="1" max="{{ $tableCount }}"
                   value="{{ old('meja', $tableNumber) }}" required @error('meja') aria-invalid="true" aria-describedby="meja-galat" @enderror>
            @error('meja')
                <div class="error-text" id="meja-galat">{{ $message }}</div>
            @enderror
            <div class="keypad" hidden>
                @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $digit)
                    <button type="button" data-digit="{{ $digit }}">{{ $digit }}</button>
                @endforeach
                <button type="button" data-digit="hapus">Hapus</button>
                <button type="button" data-digit="0">0</button>
            </div>
            <button class="btn btn-block btn-xl" type="submit">Mulai pesan</button>
            <p>Nomornya tertulis di papan meja.</p>
        </form>
    </div>

    @include('pelanggan.partials.pesanan-saya')

    <section>
        <h2>Yang bisa Anda pesan</h2>
        <ul class="directory">
            @foreach ($tenants as $tenant)
                <li>{{ $tenant->name }} @unless ($tenant->revenue_share_applies)<small>Bar minuman milik pengelola</small>@endunless</li>
            @endforeach
        </ul>
    </section>

    <p class="small muted mt-lg">Petugas kasir, penyewa gerai, atau pengelola? <a href="{{ route('masuk') }}">Masuk di sini</a></p>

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
