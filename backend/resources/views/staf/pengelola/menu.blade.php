@extends('layouts.staf')

@section('title', 'Menu & stok gerai')
@section('area', 'Pengelola')

@section('isi')
    <h1>Menu dan stok gerai</h1>
    <p class="muted">Hanya untuk dilihat. Perubahan menu, harga, add-on, dan stok dilakukan oleh gerai masing-masing.</p>

    <form method="get" action="{{ route('pengelola.menu') }}" class="field narrow mt">
        <select name="gerai" aria-label="Pilih gerai" onchange="this.form.submit()">
            @foreach ($tenants as $option)
                <option value="{{ $option->id }}" @selected($tenant?->id === $option->id)>{{ $option->name }}</option>
            @endforeach
        </select>
        <noscript><button class="btn btn-sm" type="submit">Lihat</button></noscript>
    </form>

    @if ($tenant)
        <div class="layout-menu">
            <div class="card table-wrap">
                <h2>Menu</h2>
                <table class="lipat">
                    <thead><tr><th>Menu</th><th>Kategori</th><th class="num">Harga</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($tenant->products as $product)
                            @php($left = $portions[$product->id]['portions'] ?? null)
                            <tr @class(['row-off' => ! $product->is_active])>
                                <td data-l="Menu"><strong>{{ $product->name }}</strong> @if ($product->addons->isNotEmpty())<div class="small muted">Add-on: {{ $product->addons->pluck('name')->join(', ') }}</div>@endif</td>
                                <td data-l="Kategori">{{ $product->category?->name ?? '-' }}</td>
                                <td data-l="Harga" class="num">@rupiah($product->price)</td>
                                <td data-l="Status">
                                    @if (! $product->is_active) Diarsipkan
                                    @elseif (! $product->is_available || $left === 0) <span class="badge badge-off">Habis</span>
                                    @elseif ($left !== null) Sisa {{ $left }} porsi
                                    @else <span class="badge badge-ok">Tersedia</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="muted">Belum ada menu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card">
                <h2>Bahan baku</h2>
                @forelse ($tenant->ingredients as $ingredient)
                    <div class="row small pair">
                        <span>{{ $ingredient->name }}</span>
                        <span>{{ number_format($ingredient->stock, 0, ',', '.') }} {{ $ingredient->unit }} @if ($ingredient->is_active && $ingredient->stock === 0) <span class="badge badge-err">✕ Habis</span> @elseif ($ingredient->is_active && $ingredient->isLow()) <span class="badge badge-wait">! Menipis</span> @endif</span>
                    </div>
                @empty
                    <p class="muted">Gerai ini belum mencatat bahan baku.</p>
                @endforelse
            </div>
        </div>
    @endif
@endsection
