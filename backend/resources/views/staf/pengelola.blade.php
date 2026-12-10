@extends('layouts.app')

@section('title', 'Rekap bagi hasil')
@section('area', 'Dasbor pengelola')

@section('content')
    @include('staf.partials.nav-pengelola')
    <h1>Rekap penjualan dan bagi hasil</h1>
    <p class="muted">Dihitung dari pesanan yang sudah lunas. Bagian setiap gerai disimpan saat pembayaran terkonfirmasi, sehingga angka tidak berubah ketika dibuka ulang.</p>

    @include('staf.partials.periode', ['route' => 'pengelola.bagi-hasil'])

    @php($totals = $summary['totals'])

    <div class="stats" style="margin-bottom:1rem">
        <div class="stat"><div class="label">Penjualan gerai</div><div class="value">@rupiah($totals['gross_amount'])</div></div>
        <div class="stat"><div class="label">Bagian gerai (80%)</div><div class="value">@rupiah($totals['tenant_share'])</div></div>
        <div class="stat"><div class="label">Bagian pengelola (20%)</div><div class="value">@rupiah($totals['platform_fee'])</div></div>
        <div class="stat"><div class="label">Penjualan bar (tanpa bagi hasil)</div><div class="value">@rupiah($totals['exempt_gross_amount'])</div></div>
    </div>

    <div class="card">
        <h2>Per gerai · {{ $period['label'] }}</h2>
        @if ($summary['rows'] === [])
            <p class="muted">Belum ada pesanan lunas pada periode ini.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Gerai</th>
                            <th class="num">Pesanan</th>
                            <th class="num">Penjualan</th>
                            <th class="num">Bagian gerai (80%)</th>
                            <th class="num">Bagian pengelola (20%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['rows'] as $row)
                            <tr>
                                <td>{{ $row['tenant_name'] }}</td>
                                <td class="num">{{ $row['order_count'] }}</td>
                                <td class="num">@rupiah($row['gross_amount'])</td>
                                <td class="num">@rupiah($row['tenant_share'])</td>
                                <td class="num">@rupiah($row['platform_fee'])</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total</td>
                            <td class="num">{{ $totals['order_count'] }}</td>
                            <td class="num">@rupiah($totals['gross_amount'])</td>
                            <td class="num">@rupiah($totals['tenant_share'])</td>
                            <td class="num">@rupiah($totals['platform_fee'])</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Dikelola pengelola (tanpa bagi hasil)</h2>
        @if ($summary['exempt_rows'] === [])
            <p class="muted">Belum ada penjualan pada periode ini.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Unit</th><th class="num">Pesanan</th><th class="num">Penjualan</th></tr></thead>
                    <tbody>
                        @foreach ($summary['exempt_rows'] as $row)
                            <tr>
                                <td>{{ $row['tenant_name'] }}</td>
                                <td class="num">{{ $row['order_count'] }}</td>
                                <td class="num">@rupiah($row['gross_amount'])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <p class="small muted">Penyaluran dana ke rekening gerai dilakukan pengelola di luar sistem. Pajak, biaya layanan pembayaran, listrik, air, dan uang jaminan tidak dihitung.</p>
@endsection
