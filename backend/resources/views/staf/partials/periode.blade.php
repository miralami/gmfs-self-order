{{-- Pemilih periode. $period dari App\Support\Period::fromRequest(); $route nama rute; $anchor opsional. --}}
@php($anchor ??= '')
<div class="card no-print">
    <div class="row-wrap">
        @foreach (\App\Support\Period::presets() as $label => $range)
            @php($on = $range['dari'] === $period['from'] && $range['sampai'] === $period['to'])
            <a @class(['btn btn-ghost btn-sm', 'btn-on' => $on]) @if ($on) aria-current="true" @endif href="{{ route($route, $range).$anchor }}">{{ $label }}</a>
        @endforeach
    </div>
    <form method="get" action="{{ route($route).$anchor }}" class="filter mt">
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
        <p class="small muted mt">{{ $note }}</p>
    @endif
</div>
