@extends('layouts.staf')

@section('title', 'Pendapatan · '.($tenant?->name ?? 'Gerai'))
@section('area', 'Penyewa gerai')

@section('isi')
    <div class="page-head">
        <div>
            <h1>Pendapatan {{ $tenant->name }}</h1>
            <p><strong>{{ $period['label'] }}</strong></p>
        </div>
        <div class="row-wrap no-print">
            <button class="btn btn-ghost" type="button" onclick="window.print()">Cetak</button>
            <a class="btn btn-ghost" href="{{ route('gerai.pendapatan.ekspor', ['dari' => $period['from'], 'sampai' => $period['to']]) }}">Unduh CSV</a>
        </div>
    </div>
    @include('staf.partials.periode', ['route' => 'gerai.pendapatan'])
    @include('staf.partials.rincian')
    <p class="small muted">Uangnya disalurkan pengelola di luar sistem ini.</p>
@endsection
