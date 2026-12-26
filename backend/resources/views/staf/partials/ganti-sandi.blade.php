{{-- Ganti kata sandi satu akun. $account. --}}
@php($bag = $errors->getBag('sandi'.$account->id))
<details class="inline-form" @if ($bag->any()) open @endif>
    <summary>Ganti sandi</summary>
    <form method="post" action="{{ route('pengelola.akun.sandi', $account) }}" class="filter" data-confirm="Ganti kata sandi {{ $account->email }}? Kata sandi lamanya langsung tidak berlaku.">
        @csrf
        <div class="field grow">
            <label for="sandi-{{ $account->id }}">Kata sandi baru, minimal 8 karakter</label>
            <input id="sandi-{{ $account->id }}" type="text" name="password" minlength="8" autocomplete="off" @if ($bag->any()) aria-invalid="true" @endif required>
            @if ($bag->any())
                <div class="error-text">✕ {{ $bag->first() }}</div>
            @endif
        </div>
        <button class="btn" type="submit">Simpan sandi</button>
    </form>
</details>
