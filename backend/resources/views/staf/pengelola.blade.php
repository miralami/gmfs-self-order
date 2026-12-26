@extends('layouts.staf')

@section('title', 'Rekap bagi hasil')
@section('area', 'Pengelola')

@php($totals = $summary['totals'])
@php($range = ['dari' => $period['from'], 'sampai' => $period['to']])

@section('isi')
    <div class="page-head">
        <div>
            <h1>Rekap bagi hasil</h1>
            <p><strong>{{ $period['label'] }}</strong></p>
        </div>
        <div class="row-wrap no-print">
            <button class="btn btn-ghost" type="button" onclick="window.print()">Cetak</button>
            <a class="btn btn-ghost" href="{{ route('pengelola.bagi-hasil.ekspor', $range) }}">Unduh CSV</a>
        </div>
    </div>

    @include('staf.partials.periode', ['route' => 'pengelola.bagi-hasil'])

    @if ($period['running'])
        <p class="alert alert-warn">! Periode ini belum selesai, jadi angkanya masih bisa bertambah.</p>
    @endif

    <div class="stats">
        <div class="stat"><div class="label">Penjualan gerai</div><div class="value">@rupiah($totals['gross_amount'])</div></div>
        <div class="stat stat-main"><div class="label">Hak semua gerai (80%)</div><div class="value">@rupiah($totals['tenant_share'])</div></div>
        <div class="stat"><div class="label">Bagian pengelola (20%)</div><div class="value">@rupiah($totals['platform_fee'])</div></div>
        <div class="stat"><div class="label">Penjualan bar, tanpa bagi hasil</div><div class="value">@rupiah($totals['exempt_gross_amount'])</div></div>
    </div>

    <div class="card table-wrap">
        <table class="lipat lipat-rekap">
            <caption class="sr-only">Penjualan dan bagi hasil per gerai, {{ $period['label'] }}</caption>
            <thead>
                <tr>
                    <th>Gerai</th>
                    <th class="num">Pesanan</th>
                    <th class="num">Penjualan</th>
                    <th class="num">Hak gerai 80%</th>
                    <th class="num">Pengelola 20%</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($summary['rows'] as $row)
                    <tr @class(['row-zero' => $row['order_count'] === 0])>
                        <td data-l="Gerai">
                            @if ($row['order_count'] > 0)
                                <a href="{{ route('pengelola.bagi-hasil.gerai', [$row['tenant_id'], ...$range]) }}">{{ $row['tenant_name'] }}</a>
                            @else
                                {{ $row['tenant_name'] }}
                            @endif
                        </td>
                        <td data-l="Pesanan" class="num">{{ $row['order_count'] }}</td>
                        <td data-l="Penjualan" class="num">@rupiah($row['gross_amount'])</td>
                        <td data-l="Hak gerai 80%" class="num num-main">@rupiah($row['tenant_share'])</td>
                        <td data-l="Pengelola 20%" class="num">@rupiah($row['platform_fee'])</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Belum ada gerai aktif.</td></tr>
                @endforelse
                <tr class="row-total">
                    <td data-l="Gerai">Total {{ count($summary['rows']) }} gerai</td>
                    <td data-l="Pesanan" class="num">{{ $totals['order_count'] }}</td>
                    <td data-l="Penjualan" class="num">@rupiah($totals['gross_amount'])</td>
                    <td data-l="Hak gerai 80%" class="num num-main">@rupiah($totals['tenant_share'])</td>
                    <td data-l="Pengelola 20%" class="num">@rupiah($totals['platform_fee'])</td>
                </tr>
            </tbody>
            @if ($summary['exempt_rows'] !== [])
                <tbody>
                    <tr class="subhead"><td colspan="5">Milik pengelola, tanpa bagi hasil</td></tr>
                    @foreach ($summary['exempt_rows'] as $row)
                        <tr>
                            <td data-l="Gerai">
                                @if ($row['order_count'] > 0)
                                    <a href="{{ route('pengelola.bagi-hasil.gerai', [$row['tenant_id'], ...$range]) }}">{{ $row['tenant_name'] }}</a>
                                @else
                                    {{ $row['tenant_name'] }}
                                @endif
                            </td>
                            <td data-l="Pesanan" class="num">{{ $row['order_count'] }}</td>
                            <td data-l="Penjualan" class="num">@rupiah($row['gross_amount'])</td>
                            <td data-l="Hak gerai 80%" class="num">-</td>
                            <td data-l="Pengelola 20%" class="num">-</td>
                        </tr>
                    @endforeach
                </tbody>
            @endif
        </table>
    </div>

    <p class="small muted">Hanya pesanan lunas yang dihitung, menurut waktu pembayarannya.@if ($note = \App\Support\BusinessDay::note()) <span class="print-only-inline">{{ $note }}</span>@endif Bagian pengelola 20% per pesanan dibulatkan ke bawah ke rupiah penuh, sisanya untuk gerai.<span class="no-print"> Pilih nama gerai untuk melihat setiap pesanan di balik angkanya, atau mencetaknya untuk gerai itu.</span></p>
    <p class="small muted">Penyaluran dana dilakukan pengelola di luar sistem. Pajak, pengembalian dana, biaya layanan pembayaran, listrik, air, dan uang jaminan tidak dihitung.</p>
    @if (config('kiosk.mark_additional_features'))
        <p class="small muted no-print">@include('staf.partials.tambahan') Cetak, unduh CSV, dan rincian per gerai adalah fitur tambahan.</p>
    @endif
    <p class="print-only small">Dicetak {{ now()->translatedFormat('j F Y') }}, @jam(now()) oleh {{ auth()->user()->name }}.</p>
@endsection
