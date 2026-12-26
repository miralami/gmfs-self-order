@extends('layouts.staf')

@section('title', 'Riwayat pesanan')
@section('area', 'Pengelola')

@section('isi')
    <h1>Riwayat pesanan</h1>
    @if ($period['note'])
        <div class="alert alert-warn" role="status">! {{ $period['note'] }}</div>
    @endif

    <form method="get" action="{{ route('pengelola.pesanan') }}" class="card">
        <div class="filter">
            <div class="field grow"><label for="dari">Dari</label><input id="dari" type="date" name="dari" value="{{ $period['from'] }}"></div>
            <div class="field grow"><label for="sampai">Sampai</label><input id="sampai" type="date" name="sampai" value="{{ $period['to'] }}"></div>
            <div class="field grow">
                <label for="gerai">Gerai</label>
                <select id="gerai" name="gerai">
                    <option value="">Semua gerai</option>
                    @foreach ($tenants as $tenant)
                        <option value="{{ $tenant->id }}" @selected(($filters['gerai'] ?? null) == $tenant->id)>{{ $tenant->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field grow">
                <label for="metode">Metode</label>
                <select id="metode" name="metode">
                    <option value="">Semua</option>
                    <option value="qris" @selected(($filters['metode'] ?? null) === 'qris')>QRIS</option>
                    <option value="cash" @selected(($filters['metode'] ?? null) === 'cash')>Tunai</option>
                </select>
            </div>
            <div class="field grow">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua</option>
                    @foreach (['paid' => 'Lunas', 'unpaid' => 'Menunggu pembayaran', \App\Http\Controllers\Web\Pengelola\OrderHistoryController::WAITING_GERAI => 'Lunas, belum disiapkan gerai', 'expired' => 'Kedaluwarsa'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field grow"><label for="cari">Kode atau meja</label><input id="cari" type="search" name="cari" placeholder="mis. meja 25" value="{{ $filters['cari'] ?? '' }}"></div>
            <button class="btn" type="submit">Tampilkan</button>
            <a class="btn btn-soft" href="{{ route('pengelola.pesanan.ekspor', request()->query()) }}">Unduh CSV</a>
        </div>
    </form>

    <p class="small muted"><strong>{{ $checkouts->total() }} pesanan, @rupiah($total)</strong>{{ $everyDate ? ' dengan kode itu, dari semua tanggal.' : ' · '.$period['label'].'.' }} {{ ($filters['status'] ?? null) === 'paid' ? 'Periode dihitung dari waktu pembayaran, sama dengan rekap bagi hasil.' : 'Periode dihitung dari waktu pesanan dibuat.' }} {{ \App\Support\BusinessDay::note() }} File CSV berisi satu baris per pesanan gerai.</p>

    <div class="card table-wrap">
        <table class="lipat">
            <thead><tr><th>Waktu</th><th>Kode</th><th>Meja</th><th class="col-lebar">Gerai dan menu</th><th>Pembayaran</th><th class="num">Total</th></tr></thead>
            <tbody>
                @forelse ($checkouts as $checkout)
                    <tr>
                        <td data-l="Waktu" class="nowrap">{{ $checkout->created_at->translatedFormat('j M') }}, @jam($checkout->created_at)</td>
                        <td data-l="Kode" class="mono nowrap"><a href="{{ route('pengelola.pesanan.rincian', $checkout) }}">{{ $checkout->order_code }}</a></td>
                        <td data-l="Meja">{{ $checkout->table_number ?? '-' }}</td>
                        <td data-l="Gerai dan menu" class="small">
                            @foreach ($checkout->items->groupBy('tenant_id') as $tenantId => $items)
                                @php($part = $checkout->tenantOrders->firstWhere('tenant_id', $tenantId))
                                <div><strong>{{ $part?->tenant?->name }}</strong>{{ $part?->status === 'paid' ? ' (belum disiapkan)' : '' }}:
                                    {{ $items->map(fn ($item) => $item->quantity.'× '.$item->product_name.($item->addons->isNotEmpty() ? ' (+ '.$item->addons->pluck('addon_name')->join(', ').')' : ''))->join(', ') }}</div>
                            @endforeach
                        </td>
                        <td data-l="Pembayaran">@include('staf.partials.status-bayar', ['checkout' => $checkout])</td>
                        <td data-l="Total" class="num">@rupiah($checkout->total_amount)</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Tidak ada pesanan untuk pilihan ini. <a href="{{ route('pengelola.pesanan', [...request()->except('page'), 'dari' => \App\Support\BusinessDay::today()->subMonths(3)->toDateString(), 'sampai' => \App\Support\BusinessDay::today()->toDateString()]) }}">Cari di 3 bulan terakhir</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('staf.partials.halaman', ['paginator' => $checkouts])
@endsection
