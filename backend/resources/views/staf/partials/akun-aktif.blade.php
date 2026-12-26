{{-- Tombol aktif/nonaktif satu akun, dengan akibatnya disebut dulu. $account. --}}
<form method="post" action="{{ route('pengelola.akun.aktif', $account) }}" @if ($account->is_active) data-confirm="Nonaktifkan {{ $account->email }}? Akun ini langsung tidak bisa masuk sampai diaktifkan lagi." @endif>
    @csrf
    <button class="btn btn-ghost btn-sm" type="submit">{{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
</form>
