{{-- Isi navigasi staf, dipakai di kolom kiri (layar lebar) dan di menu lipat (ponsel). $nav, $extra. --}}
@foreach ($nav as $group => $links)
    <div>
        <p class="side-title">{{ $group }} @if (in_array($group, $extra, true)) @include('staf.partials.tambahan')@endif</p>
        <div class="side-links">
            @foreach ($links as [$label, $url, $pattern])
                @php($active = request()->routeIs($pattern))
                <a href="{{ $url }}" @class(['on' => $active]) @if ($active) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </div>
@endforeach
@if (config('kiosk.mark_additional_features') && $extra !== [])
    <p class="side-note"><span class="extra" aria-hidden="true">*</span> fitur tambahan, di luar naskah</p>
@endif
