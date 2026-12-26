{{-- Pesanan untuk satu gerai di halaman status pelanggan. $order, $itemsByTenant. --}}
@php($status = $order->status)
<div class="row row-top row-fold">
    <div>
        <h3>{{ $order->tenant?->name }}</h3>
        {{-- Sebelum lunas hanya ada satu kode yang perlu dibaca: kode pesanan untuk kasir. --}}
        @if (in_array($status, ['paid', 'queued'], true))
            <span class="small muted">Kode gerai <span class="mono">{{ $order->public_code }}</span></span>
        @endif
    </div>
    @if ($status !== 'unpaid')
    <span class="badge {{ match ($status) { 'queued' => 'badge-ok', 'paid' => 'badge-info', 'unpaid' => 'badge-wait', default => 'badge-off' } }}">{{ \App\Support\OrderStatus::tenantOrder($status) }}</span>
    @endif
</div>
@foreach ($itemsByTenant->get($order->tenant_id, collect()) as $item)
    <div class="cart-line">
        <div>
            {{ $item->quantity }} × {{ $item->product_name }}
            @if ($item->addons->isNotEmpty())
                <div class="small muted">+ {{ $item->addons->pluck('addon_name')->join(', ') }}</div>
            @endif
        </div>
        <div class="right">@rupiah($item->line_total)</div>
    </div>
@endforeach
