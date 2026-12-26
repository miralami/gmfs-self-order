@extends('layouts.staf')

@section('title', ($waiting->isNotEmpty() ? '('.$waiting->count().') ' : '').'Kasir')
@section('area', 'Kasir')
@section('refresh', '10')

@section('topbar')
    @include('staf.partials.bunyi')
@endsection

@section('isi')
    <div class="page-head kasir-head">
        <h1>{{ $search === '' ? 'Menunggu pembayaran' : 'Hasil "'.$search.'"' }}{{ $elsewhere->isEmpty() ? ' ('.$waiting->count().')' : '' }}</h1>
        <form method="get" action="{{ route('kasir.index') }}" class="search">
            <input type="search" name="cari" value="{{ $search }}" placeholder="Nomor meja atau kode" aria-label="Cari nomor meja atau kode pesanan" autocomplete="off" autocapitalize="characters">
            <button class="btn" type="submit">Cari</button>
            @if ($search !== '')
                <a class="btn btn-ghost" href="{{ route('kasir.index') }}">Semua</a>
            @endif
        </form>
    </div>

    @if ($waiting->isEmpty())
        <div class="empty">
            @if ($elsewhere->isNotEmpty())
                <ul class="items">
                    @foreach ($elsewhere as $checkout)
                        <li><span class="badge {{ $checkout->status === 'paid' ? 'badge-ok' : 'badge-off' }}">{{ $checkout->status === 'paid' ? '✓ Sudah lunas' : ($checkout->isUnpaid() && ! $checkout->hasExpired() ? 'QRIS' : '✕ Lewat batas') }}</span> <strong class="mono">{{ $checkout->order_code }}</strong>, meja {{ $checkout->table_number ?? '-' }}:
                            @if ($checkout->status === 'paid') sudah lunas {{ $checkout->paid_at?->translatedFormat('j M') }}, @jam($checkout->paid_at) ({{ $checkout->isCash() ? 'tunai' : 'QRIS' }}).
                            @elseif ($checkout->isUnpaid() && ! $checkout->hasExpired()) menunggu dibayar dengan QRIS, bukan tunai.
                            @else sudah lewat batas waktu @jam($checkout->expires_at). Minta pelanggan memesan ulang.
                            @endif
                        </li>
                    @endforeach
                </ul>
            @elseif ($search !== '')
                Tidak ada pesanan 24 jam terakhir dengan {{ \App\Support\OrderSearch::table($search) !== null ? 'nomor meja' : 'kode' }} itu. Coba cari dengan {{ \App\Support\OrderSearch::table($search) !== null ? 'kode pesanan' : 'nomor meja' }}.
            @else
                Belum ada pesanan tunai yang menunggu. Pesanan baru muncul sendiri di sini.
            @endif
        </div>
    @else
        @php($perTable = $waiting->countBy('table_number'))
        <div class="antre">
            @foreach ($waiting as $checkout)
                @php($minutes = (int) ceil(now()->diffInMinutes($checkout->expires_at)))
                <article class="antre-baris" data-key="{{ $checkout->order_code }}" data-pesanan-baru="{{ $checkout->order_code }}">
                    <div class="table-no"><small>Meja</small><b>{{ $checkout->table_number ?? '-' }}</b></div>
                    <div>
                        <div class="order-code">{{ $checkout->order_code }}</div>
                        <span class="badge {{ $minutes <= 2 ? 'badge-err' : ($minutes <= 5 ? 'badge-wait' : 'badge-plain') }}">{{ $minutes <= 5 ? '! ' : '' }}Sisa {{ $minutes }} menit</span>
                        @if ($perTable[$checkout->table_number] > 1)
                            <span class="badge badge-info">{{ $perTable[$checkout->table_number] }} pesanan di meja ini</span>
                        @endif
                    </div>
                    <details class="antre-isi" id="isi-{{ $checkout->id }}">
                        <summary>{{ $checkout->items->sum('quantity') }} item, {{ $checkout->tenantOrders->pluck('tenant.name')->join(', ') }}</summary>
                        @foreach ($checkout->items->groupBy('tenant_id') as $tenantId => $items)
                            <div class="mt">
                                <strong>{{ $checkout->tenantOrders->firstWhere('tenant_id', $tenantId)?->tenant?->name }}</strong>
                                @foreach ($items as $item)
                                    <div>{{ $item->quantity }}× {{ $item->product_name }}@if ($item->addons->isNotEmpty()) (+ {{ $item->addons->pluck('addon_name')->join(', ') }})@endif</div>
                                @endforeach
                            </div>
                        @endforeach
                    </details>
                    <span class="big nowrap antre-total">@rupiah($checkout->total_amount)</span>
                    <form method="post" action="{{ route('kasir.konfirmasi', $checkout->reference) }}"
                          data-confirm="Sudah menerima {{ \App\Support\Rupiah::format($checkout->total_amount) }} tunai untuk {{ $checkout->order_code }}, meja {{ $checkout->table_number ?? '-' }}?" data-confirm-ok="Ya, sudah terima {{ \App\Support\Rupiah::format($checkout->total_amount) }}">
                        @csrf
                        <button class="btn btn-lg btn-block" type="submit">Konfirmasi lunas</button>
                    </form>
                </article>
            @endforeach
        </div>
        <p class="small muted">Cocokkan kode, terima uangnya, lalu konfirmasi. Yang paling cepat habis waktunya di atas. Diperbarui @jam(now()).</p>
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
        <p class="small muted">Salah konfirmasi? Status lunas tidak bisa dibatalkan dan gerai sudah menerima pesanannya. Catat kodenya, lalu beri tahu gerai dan pengelola.</p>
    @endif
@endsection
