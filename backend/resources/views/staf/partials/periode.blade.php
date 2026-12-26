{{-- Pemilih periode. $period dari App\Support\Period::fromRequest(); $route nama rute; $params parameter rute, opsional. --}}
@php($params ??= [])
@if ($period['note'])
    <div class="alert alert-warn no-print" role="status">! {{ $period['note'] }}</div>
@endif
<div class="card no-print periode">
    <div class="row-wrap">
        @foreach (\App\Support\Period::presets() as $label => $range)
            @php($on = $range['dari'] === $period['from'] && $range['sampai'] === $period['to'])
            <a @class(['btn btn-ghost btn-sm', 'btn-on' => $on]) @if ($on) aria-current="true" @endif href="{{ route($route, [...$params, ...$range]) }}">{{ $label }}</a>
        @endforeach
    </div>
    <form method="get" action="{{ route($route, $params) }}" class="filter">
        <div class="field grow">
            <label for="dari">Dari</label>
            <input id="dari" type="date" name="dari" value="{{ $period['from'] }}">
        </div>
        <div class="field grow">
            <label for="sampai">Sampai</label>
            <input id="sampai" type="date" name="sampai" value="{{ $period['to'] }}">
        </div>
        <button class="btn" type="submit">Tampilkan</button>
    </form>
    @if ($note = \App\Support\BusinessDay::note())
        <p class="small muted">{{ $note }}</p>
    @endif
</div>
