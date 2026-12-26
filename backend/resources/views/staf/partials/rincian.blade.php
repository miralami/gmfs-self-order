    @if ($period['running'])
        <p class="alert alert-warn">! Periode ini belum selesai, jadi angkanya masih bisa bertambah.</p>
    @endif
{{-- Rincian bagi hasil satu gerai: satu baris per pesanan lunas, jumlahnya sama dengan rekap. $tenant, $orders, $period. --}}
@php($shares = $tenant->revenue_share_applies)
<div class="stats">
    <div class="stat"><div class="label">Penjualan</div><div class="value">@rupiah($orders->sum('total_amount'))</div><div class="small muted">{{ $orders->count() }} pesanan lunas</div></div>
    @if ($shares)
        <div class="stat stat-main"><div class="label">Hak gerai (80%)</div><div class="value">@rupiah($orders->sum('tenant_share_amount'))</div></div>
        <div class="stat"><div class="label">Bagian pengelola (20%)</div><div class="value">@rupiah($orders->sum('platform_fee_amount'))</div></div>
    @else
        <div class="stat"><div class="label">Bagi hasil</div><div class="value-text">Tidak berlaku, bar milik pengelola</div></div>
    @endif
</div>

@if ($orders->isEmpty())
    <div class="empty">Belum ada pesanan lunas pada {{ $period['label'] }}.</div>
@else
    <div class="card table-wrap">
        <table class="lipat">
            <caption class="sr-only">Pesanan lunas {{ $tenant->name }}, {{ $period['label'] }}</caption>
            <thead><tr><th>Dibayar</th><th>Kode</th><th>Meja</th><th class="col-lebar">Menu</th><th class="num">Penjualan</th>@if ($shares)<th class="num">Hak gerai 80%</th><th class="num">Pengelola 20%</th>@endif</tr></thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td data-l="Dibayar" class="nowrap">{{ $order->paid_at?->translatedFormat('j M') }}, @jam($order->paid_at)<div class="small muted">{{ $order->checkout?->isCash() ? 'Tunai' : 'QRIS' }}</div></td>
                        <td data-l="Kode" class="mono nowrap">{{ $order->checkout?->order_code }}</td>
                        <td data-l="Meja">{{ $order->checkout?->table_number ?? '-' }}</td>
                        <td data-l="Menu" class="small">{{ \App\Support\StatementCsv::items($order->items) }}</td>
                        <td data-l="Penjualan" class="num">@rupiah($order->total_amount)</td>
                        @if ($shares)
                            <td data-l="Hak gerai 80%" class="num num-main">@rupiah($order->tenant_share_amount)</td>
                            <td data-l="Pengelola 20%" class="num">@rupiah($order->platform_fee_amount)</td>
                        @endif
                    </tr>
                @endforeach
                <tr class="row-total">
                    <td colspan="4">Total {{ $orders->count() }} pesanan</td>
                    <td data-l="Penjualan" class="num">@rupiah($orders->sum('total_amount'))</td>
                    @if ($shares)
                        <td data-l="Hak gerai 80%" class="num num-main">@rupiah($orders->sum('tenant_share_amount'))</td>
                        <td data-l="Pengelola 20%" class="num">@rupiah($orders->sum('platform_fee_amount'))</td>
                    @endif
                </tr>
            </tbody>
        </table>
    </div>
@endif
<p class="small muted">Hanya menu gerai ini dari pesanan yang sudah lunas, menurut waktu pembayarannya.@if ($shares) Bagian pengelola dibulatkan ke bawah per pesanan, sisanya untuk gerai.@endif {{ \App\Support\BusinessDay::note() }}</p>
