{{-- Isi bon, dikelompokkan per gerai. $cart dari CustomerController::cartQuote(). --}}
@foreach ($cart['groups'] as $group)
    <div class="cart-group" data-key="g-{{ $group['tenant_name'] }}">
        <div class="row">
            <h3>{{ $group['tenant_name'] }}</h3>
            <strong class="nowrap" data-count="g-{{ $group['tenant_name'] }}">@rupiah($group['total'])</strong>
        </div>

        @foreach ($group['items'] as $item)
            <div class="cart-line" data-key="l-{{ $item['key'] }}">
                <div>
                    <div>{{ $item['product_name'] }}</div>
                    @if ($item['addons'] !== [])
                        <ul class="addon-list">
                            @foreach ($item['addons'] as $addon)
                                <li>+ {{ $addon['name'] }} <span class="nowrap">(@rupiah($addon['price']))</span></li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($item['error'] ?? null)
                        <div class="error-text">✕ {{ $item['error'] }}</div>
                        @if ($item['left'] ?? null)
                            <form method="post" action="{{ route('keranjang.ubah') }}" data-live="sisa-{{ $item['key'] }}">
                                @csrf
                                <input type="hidden" name="line" value="{{ $item['key'] }}">
                                <input type="hidden" name="quantity" value="{{ $item['left'] }}">
                                <button class="btn btn-soft btn-sm" type="submit">Jadikan {{ $item['left'] }}</button>
                            </form>
                        @endif
                    @else
                        <div class="small muted">@rupiah($item['unit_price'] + $item['addons_amount']){{ $item['full'] ? ', jumlah paling banyak' : '' }}</div>
                    @endif
                </div>

                <div class="stepper">
                    <form method="post" action="{{ route('keranjang.ubah') }}" data-live="kurang-{{ $item['key'] }}">
                        @csrf
                        <input type="hidden" name="line" value="{{ $item['key'] }}">
                        <input type="hidden" name="quantity" value="{{ $item['quantity'] - 1 }}">
                        <button class="btn btn-step" type="submit" aria-label="{{ $item['quantity'] === 1 ? 'Hapus' : 'Kurangi' }} {{ $item['product_name'] }}">
                            @if ($item['quantity'] === 1)
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/></svg>
                            @else
                                −
                            @endif
                        </button>
                    </form>
                    <span class="qty" data-pop="{{ $item['key'] }}">{{ $item['quantity'] }}</span>
                    <form method="post" action="{{ route('keranjang.ubah') }}" data-live="lebih-{{ $item['key'] }}">
                        @csrf
                        <input type="hidden" name="line" value="{{ $item['key'] }}">
                        <input type="hidden" name="quantity" value="{{ min($item['quantity'] + 1, 50) }}">
                        <button class="btn btn-step" type="submit" aria-label="Tambah {{ $item['product_name'] }}" @disabled($item['full'])>+</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endforeach
