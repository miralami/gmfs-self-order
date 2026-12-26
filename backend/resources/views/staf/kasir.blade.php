@extends('layouts.staf')

@section('title', ($waiting->isNotEmpty() ? '('.$waiting->count().') ' : '').'Kasir')
@section('area', 'Kasir')
@section('refresh', '20')

@section('isi')
    <div class="page-head">
        <div>
            <h1>Pembayaran tunai</h1>
            <p class="muted">Cocokkan kode pelanggan, terima uangnya, lalu konfirmasi. Pesanan baru diteruskan ke gerai setelah itu.</p>
        </div>
        <form method="get" action="{{ route('kasir.index') }}" class="search">
            <input type="search" name="cari" value="{{ $search }}" placeholder="Kode atau nomor meja" aria-label="Cari kode pesanan atau nomor meja" autocomplete="off" autocapitalize="characters">
            <button class="btn" type="submit">Cari</button>
        </form>
    </div>

    <div class="row row-fold">
        <h2>{{ $search === '' ? 'Menunggu pembayaran' : 'Hasil untuk "'.$search.'"' }} ({{ $waiting->count() }})</h2>
        @if ($search !== '')
            <a href="{{ route('kasir.index') }}">Tampilkan semua</a>
        @else
            <span class="small muted">Diperbarui @jam(now()), otomatis tiap 20 detik</span>
        @endif
    </div>

    @if ($waiting->isEmpty())
        <div class="empty">
            @if ($search !== '')
                Tidak ada pesanan tunai yang menunggu dengan kode atau meja itu. Pesanan yang sudah lunas ada di daftar bawah; yang lewat batas waktu harus dipesan ulang.
            @else
                Belum ada pesanan tunai yang menunggu pembayaran.
            @endif
        </div>
    @else
        <div class="orders">
            @foreach ($waiting as $checkout)
                <article class="order" data-key="{{ $checkout->order_code }}">
                    <div class="order-top">
                        <div>
                            <div class="order-code">{{ $checkout->order_code }}</div>
                            <div class="small">Batas @jam($checkout->expires_at), <span class="since">sisa {{ (int) ceil(now()->diffInMinutes($checkout->expires_at)) }} menit</span></div>
                        </div>
                        <div class="table-no"><small>Meja</small><b>{{ $checkout->table_number ?? '-' }}</b></div>
                    </div>

                    <div class="order-body stack">
                        @foreach ($checkout->items->groupBy('tenant_id') as $tenantId => $items)
                            <div>
                                <strong>{{ $checkout->tenantOrders->firstWhere('tenant_id', $tenantId)?->tenant?->name }}</strong>
                                @foreach ($items as $item)
                                    <div>{{ $item->quantity }}× {{ $item->product_name }}@if ($item->addons->isNotEmpty()) (+ {{ $item->addons->pluck('addon_name')->join(', ') }})@endif</div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    <div class="order-foot">
                        <span class="big nowrap">@rupiah($checkout->total_amount)</span>
                        <form method="post" action="{{ route('kasir.konfirmasi', $checkout->reference) }}"
                              data-confirm="Sudah menerima {{ \App\Support\Rupiah::format($checkout->total_amount) }} tunai untuk {{ $checkout->order_code }}, meja {{ $checkout->table_number ?? '-' }}?">
                            @csrf
                            <button class="btn" type="submit">Konfirmasi lunas</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <h2 class="mt-lg">Baru dikonfirmasi</h2>
    @if ($confirmed->isEmpty())
        <div class="empty">Belum ada pembayaran tunai yang dikonfirmasi.</div>
    @else
        <div class="card table-wrap">
            <table class="lipat">
                <thead>
                    <tr><th>Waktu</th><th>Kode</th><th>Meja</th><th>Kasir</th><th class="num">Jumlah</th></tr>
                </thead>
                <tbody>
                    @foreach ($confirmed as $attempt)
                        <tr>
                            <td data-l="Waktu" class="nowrap">{{ $attempt->settled_at?->translatedFormat('j M') }}, @jam($attempt->settled_at)</td>
                            <td data-l="Kode" class="mono nowrap">{{ $attempt->checkout?->order_code }}</td>
                            <td data-l="Meja">{{ $attempt->checkout?->table_number ?? '-' }}</td>
                            <td data-l="Kasir">{{ $attempt->confirmedBy?->name }}</td>
                            <td data-l="Jumlah" class="num">@rupiah($attempt->amount)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
