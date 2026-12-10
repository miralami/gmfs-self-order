{{-- Pemilih periode laporan. $period dari App\Support\Period::fromRequest(); $route nama rute halaman ini. --}}
<form method="get" action="{{ route($route) }}" class="card">
    <div class="row" style="flex-wrap:wrap;align-items:flex-end">
        <div class="field" style="margin:0;flex:1 1 150px">
            <label for="dari">Dari</label>
            <input id="dari" type="date" name="dari" value="{{ $period['from'] }}">
        </div>
        <div class="field" style="margin:0;flex:1 1 150px">
            <label for="sampai">Sampai</label>
            <input id="sampai" type="date" name="sampai" value="{{ $period['to'] }}">
        </div>
        <button class="btn" type="submit">Tampilkan</button>
    </div>
    <div class="row-wrap" style="margin-top:.75rem">
        @foreach (\App\Support\Period::presets() as $label => $range)
            <a class="btn btn-ghost btn-sm" href="{{ route($route, $range) }}">{{ $label }}</a>
        @endforeach
    </div>
</form>
