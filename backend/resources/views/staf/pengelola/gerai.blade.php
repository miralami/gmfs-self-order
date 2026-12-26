@extends('layouts.staf')

@section('title', 'Gerai')
@section('area', 'Pengelola')

{{-- Isian gerai baru memakai account_name; isian "tambah akun" di dalam gerai membawa untuk_gerai supaya galatnya muncul di tempatnya. --}}
@php($failedIn = old('untuk_gerai'))
@php($failedNew = $errors->any() && old('gerai_baru'))

@section('isi')
    <div class="page-head">
        <div>
            <h1>Daftar gerai</h1>
            <p class="muted">{{ ucfirst(\App\Support\GeraiCount::phrase($tenants->where('is_active', true)->pluck('revenue_share_applies'))) }} aktif. Pilih gerai untuk mengubah data dan akunnya. Gerai tidak dihapus, hanya dinonaktifkan, supaya riwayatnya utuh.</p>
        </div>
    </div>

    <details class="lipatan" id="gerai-baru" @if ($failedNew) open @endif>
        <summary><strong>+ Gerai baru</strong></summary>
        <form method="post" action="{{ route('pengelola.gerai.store') }}" class="lipatan-isi">
            @csrf
            <input type="hidden" name="gerai_baru" value="1">
            <div class="filter">
                <div class="field grow"><label for="g-name">Nama gerai</label><input id="g-name" name="name" type="text" maxlength="100" value="{{ $failedNew ? old('name') : '' }}" required>@if ($failedNew) @include('staf.partials.galat', ['name' => 'name']) @endif</div>
                <div class="field grow"><label for="g-acc">Nama penjaga</label><input id="g-acc" name="account_name" type="text" maxlength="100" value="{{ $failedNew ? old('account_name') : '' }}" required>@if ($failedNew) @include('staf.partials.galat', ['name' => 'account_name']) @endif</div>
                <div class="field grow"><label for="g-email">Email penjaga</label><input id="g-email" name="email" type="email" value="{{ $failedNew ? old('email') : '' }}" required>@if ($failedNew) @include('staf.partials.galat', ['name' => 'email']) @endif</div>
                <div class="field grow"><label for="g-pass">Kata sandi, minimal 8 karakter</label><input id="g-pass" name="password" type="text" minlength="8" autocomplete="off" required>@if ($failedNew) @include('staf.partials.galat', ['name' => 'password']) @endif</div>
            </div>
            <label class="plain mt"><input type="checkbox" name="revenue_share_applies" value="1" checked> Bagi hasil 80:20 berlaku</label>
            <button class="btn mt" type="submit">Buat gerai dan akunnya</button>
        </form>
    </details>

    @foreach ($tenants as $tenant)
        <details class="lipatan" id="gerai-{{ $tenant->id }}" @if (session('buka') === $tenant->id || (string) $failedIn === (string) $tenant->id) open @endif>
            <summary>
                <span><strong>{{ $tenant->name }}</strong>
                    <small>{{ $tenant->products_count }} menu · {{ $tenant->revenue_share_applies ? 'bagi hasil 80:20' : 'tanpa bagi hasil' }} · {{ $tenant->users->where('is_active', true)->count() }} akun aktif</small></span>
                <span class="badge {{ $tenant->is_active ? 'badge-ok' : 'badge-off' }}">{{ $tenant->is_active ? '✓ Aktif' : 'Nonaktif' }}</span>
            </summary>
            <div class="lipatan-isi">
                <form method="post" action="{{ route('pengelola.gerai.update', $tenant) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="untuk_gerai" value="{{ $tenant->id }}">
                    <div class="field narrow"><label for="n-{{ $tenant->id }}">Nama gerai</label><input id="n-{{ $tenant->id }}" type="text" name="name" maxlength="100" value="{{ $tenant->name }}" required>@if ((string) $failedIn === (string) $tenant->id) @include('staf.partials.galat', ['name' => 'name']) @endif</div>
                    <label class="plain"><input type="checkbox" name="is_active" value="1" @checked($tenant->is_active) data-confirm-off="Nonaktifkan {{ $tenant->name }}? Gerai ini langsung hilang dari layar pelanggan sampai diaktifkan lagi."> Aktif, tampil di layar pelanggan</label>
                    <label class="plain"><input type="checkbox" name="revenue_share_applies" value="1" @checked($tenant->revenue_share_applies) data-confirm-off="Hentikan bagi hasil {{ $tenant->name }}? Pembayaran berikutnya tidak lagi dipotong 20%."> Bagi hasil 80:20, untuk pembayaran berikutnya</label>
                    <div class="row-wrap mt">
                        <button class="btn" type="submit">Simpan data gerai</button>
                        <a class="btn btn-ghost" href="{{ route('pengelola.menu', ['gerai' => $tenant->id]) }}">Lihat menu dan stok</a>
                        <a class="btn btn-ghost" href="{{ route('pengelola.bagi-hasil.gerai', $tenant) }}">Rincian bagi hasil</a>
                    </div>
                </form>

                <h3 class="mt-lg">Akun penjaga</h3>
                @forelse ($tenant->users as $account)
                    <div class="akun-gerai">
                        <span class="anywhere"><strong>{{ $account->name }}</strong><br>{{ $account->email }} @unless ($account->is_active) <span class="badge badge-off">Nonaktif</span> @endunless</span>
                        @include('staf.partials.akun-aktif')
                        @include('staf.partials.ganti-sandi')
                    </div>
                @empty
                    <p class="muted">Belum ada akun.</p>
                @endforelse

                <details class="inline-form" @if ((string) $failedIn === (string) $tenant->id && old('account_name') !== null) open @endif>
                    <summary>+ Tambah akun penjaga</summary>
                    <form method="post" action="{{ route('pengelola.gerai.akun', $tenant) }}" class="filter">
                        @csrf
                        <input type="hidden" name="untuk_gerai" value="{{ $tenant->id }}">
                        @php($mine = (string) $failedIn === (string) $tenant->id)
                        <div class="field grow"><label for="p-{{ $tenant->id }}">Nama penjaga</label><input id="p-{{ $tenant->id }}" type="text" name="account_name" maxlength="100" value="{{ $mine ? old('account_name') : '' }}" required></div>
                        <div class="field grow"><label for="e-{{ $tenant->id }}">Email</label><input id="e-{{ $tenant->id }}" type="email" name="email" value="{{ $mine ? old('email') : '' }}" required>@if ($mine) @include('staf.partials.galat', ['name' => 'email']) @endif</div>
                        <div class="field grow"><label for="s-{{ $tenant->id }}">Kata sandi, minimal 8 karakter</label><input id="s-{{ $tenant->id }}" type="text" name="password" minlength="8" autocomplete="off" required>@if ($mine) @include('staf.partials.galat', ['name' => 'password']) @endif</div>
                        <button class="btn" type="submit">Tambah akun</button>
                    </form>
                </details>
            </div>
        </details>
    @endforeach
@endsection
