@extends('layouts.app')

@section('title', 'Riwayat pesanan')
@section('area', 'Dasbor pengelola')

@section('content')
    @include('staf.partials.nav-pengelola')
    <h1>Riwayat pesanan</h1>

    <form method="get" action="{{ route('pengelola.pesanan') }}" class="card">
        <div class="row" style="flex-wrap:wrap;align-items:flex-end">
            <div class="field" style="margin:0;flex:1 1 140px"><label for="dari">Dari</label><input id="dari" type="date" name="dari" value="{{ $period['from'] }}"></div>
            <div class="field" style="margin:0;flex:1 1 140px"><label for="sampai">Sampai</label><input id="sampai" type="date" name="sampai" value="{{ $period['to'] }}"></div>
            <div class="field" style="margin:0;flex:1 1 160px">
                <label for="gerai">Gerai</label>
                <select id="gerai" name="gerai">
                    <option value="">Semua gerai</option>
                    @foreach ($tenants as $tenant)
                        <option value="{{ $tenant->id }}" @selected(($filters['gerai'] ?? null) == $tenant->id)>{{ $tenant->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="margin:0;flex:1 1 120px">
                <label for="metode">Metode</label>
                <select id="metode" name="metode">
                    <option value="">Semua</option>
                    <option value="qris" @selected(($filters['metode'] ?? null) === 'qris')>QRIS</option>
                    <option value="cash" @selected(($filters['metode'] ?? null) === 'cash')>Tunai</option>
                </select>
            </div>
            <div class="field" style="margin:0;flex:1 1 150px">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua</option>
                    @foreach (['paid' => 'Lunas', 'unpaid' => 'Menunggu pembayaran', 'expired' => 'Kedaluwarsa'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="margin:0;flex:1 1 150px"><label for="cari">Kode atau meja</label><input id="cari" type="search" name="cari" value="{{ $filters['cari'] ?? '' }}"></div>
            <button class="btn" type="submit">Tampilkan</button>
            <a class="btn btn-soft" href="{{ route('pengelola.pesanan.ekspor', request()->query()) }}">Unduh CSV</a>
        </div>
    </form>

    <p class="small muted">{{ $checkouts->total() }} pesanan · {{ $period['label'] }}. File CSV berisi satu baris per pesanan gerai, bisa dibuka di Excel.</p>

    <div class="card table-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Kode</th><th>Meja</th><th>Gerai dan menu</th><th>Metode</th><th>Status</th><th class="num">Total</th></tr></thead>
            <tbody>
                @forelse ($checkouts as $checkout)
                    <tr>
                        <td>{{ $checkout->created_at->translatedFormat('j M') }} @jam($checkout->created_at)</td>
                        <td class="mono">{{ $checkout->order_code }}</td>
                        <td>{{ $checkout->table_number ?? '-' }}</td>
                        <td class="small">
                            @foreach ($checkout->items->groupBy('tenant_id') as $tenantId => $items)
                                <div><strong>{{ $checkout->tenantOrders->firstWhere('tenant_id', $tenantId)?->tenant?->name }}</strong>:
                                    {{ $items->map(fn ($item) => $item->quantity.'× '.$item->product_name.($item->addons->isNotEmpty() ? ' (+ '.$item->addons->pluck('addon_name')->join(', ').')' : ''))->join(', ') }}</div>
                            @endforeach
                        </td>
                        <td>{{ $checkout->isCash() ? 'Tunai' : 'QRIS' }}</td>
                        <td><span class="badge {{ $checkout->status === 'paid' ? 'badge-ok' : ($checkout->status === 'unpaid' ? 'badge-wait' : 'badge-off') }}">{{ \App\Support\OrderStatus::checkout($checkout->status) }}</span></td>
                        <td class="num">@rupiah($checkout->total_amount)</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">Tidak ada pesanan untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('staf.partials.halaman', ['paginator' => $checkouts])
@endsection
