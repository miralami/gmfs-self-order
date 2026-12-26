{{-- Status pembayaran satu pesanan. Batas waktu yang lewat ditampilkan apa adanya walau penjadwal belum berjalan. --}}
@php($late = $checkout->isUnpaid() && $checkout->hasExpired())
<span class="badge {{ $checkout->status === 'paid' ? 'badge-ok' : ($checkout->isUnpaid() && ! $late ? 'badge-wait' : 'badge-off') }}">{{ $late ? 'Waktu bayar habis' : \App\Support\OrderStatus::checkout($checkout->status) }}</span>
<div class="small muted">{{ $checkout->isCash() ? 'Tunai' : 'QRIS' }}</div>
