{{-- Keranjang dikelompokkan per gerai. $cart dari CustomerController::cartQuote(). --}}
@foreach ($cart['groups'] as $group)
    <div class="cart-group">
        <div class="row">
            <h3>{{ $group['tenant_name'] }}</h3>
            <span class="small muted">@rupiah($group['total'])</span>
        </div>

        @foreach ($group['items'] as $item)
            <div class="cart-line">
                <div>
                    <div>{{ $item['product_name'] }}</div>
                    @if ($item['addons'] !== [])
                        <ul class="addon-list">
                            @foreach ($item['addons'] as $addon)
                                <li>+ {{ $addon['name'] }} (@rupiah($addon['price']))</li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($item['error'] ?? null)
                        <div class="error-text">✕ {{ $item['error'] }}</div>
                    @else
                        <div class="small muted">@rupiah($item['unit_price'] + $item['addons_amount']) × {{ $item['quantity'] }}</div>
                    @endif
                </div>

                @if ($editable)
                    <div class="stepper">
                        <form method="post" action="{{ route('keranjang.ubah') }}">
                            @csrf
                            <input type="hidden" name="line" value="{{ $item['key'] }}">
                            <input type="hidden" name="quantity" value="{{ $item['quantity'] - 1 }}">
                            <button class="btn btn-step" type="submit" aria-label="Kurangi {{ $item['product_name'] }}">−</button>
                        </form>
                        <span class="qty">{{ $item['quantity'] }}</span>
                        <form method="post" action="{{ route('keranjang.ubah') }}">
                            @csrf
                            <input type="hidden" name="line" value="{{ $item['key'] }}">
                            <input type="hidden" name="quantity" value="{{ min($item['quantity'] + 1, 50) }}">
                            <button class="btn btn-step" type="submit" aria-label="Tambah {{ $item['product_name'] }}">+</button>
                        </form>
                    </div>
                @else
                    <div class="right">@rupiah($item['line_total'])</div>
                @endif
            </div>
        @endforeach
    </div>
@endforeach

<div class="total-row">
    <span>Total</span>
    <span>@rupiah($cart['grand_total'])</span>
</div>
