@extends('layouts.staf')

@section('title', 'Rincian '.$tenant->name)
@section('area', 'Pengelola')

@php($range = ['dari' => $period['from'], 'sampai' => $period['to']])

@section('isi')
    <a class="no-print" href="{{ route('pengelola.bagi-hasil', $range) }}">‹ Kembali ke rekap semua gerai</a>
    <div class="page-head mt">
        <div>
            <h1>Bagi hasil {{ $tenant->name }}</h1>
            <p><strong>{{ $period['label'] }}</strong></p>
        </div>
        <div class="row-wrap no-print">
            <button class="btn btn-ghost" type="button" onclick="window.print()">Cetak untuk gerai</button>
            <a class="btn btn-ghost" href="{{ route('pengelola.bagi-hasil.gerai.ekspor', [$tenant, ...$range]) }}">Unduh CSV</a>
        </div>
    </div>
    @include('staf.partials.periode', ['route' => 'pengelola.bagi-hasil.gerai', 'params' => ['tenant' => $tenant->id]])
    @include('staf.partials.rincian')
    <div class="print-only tanda">
        <p>Gajah Mada Food Street, rincian bagi hasil {{ $tenant->name }}, {{ $period['label'] }}.</p>
        <div><span>Pengelola</span><span>{{ $tenant->name }}</span></div>
    </div>
    <p class="print-only small">Dicetak {{ now()->translatedFormat('j F Y') }}, @jam(now()) oleh {{ auth()->user()->name }}.</p>
@endsection
