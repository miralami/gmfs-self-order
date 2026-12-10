@extends('layouts.app')

@section('title', 'Gerai')
@section('area', 'Dasbor pengelola')

@section('content')
    @include('staf.partials.nav-pengelola')
    <h1>Gerai dan akunnya</h1>
    <p class="muted">Gerai tidak dihapus, hanya dinonaktifkan, supaya riwayat pesanan dan bagi hasil tetap utuh. Menu dan stok diisi oleh gerai masing-masing.</p>

    @if ($errors->any())
        <div class="alert alert-err">✕ {{ $errors->first() }}</div>
    @endif

    <div class="layout-menu">
        <div>
            @foreach ($tenants as $tenant)
                <div @class(['card', 'product-off' => ! $tenant->is_active])>
                    <div class="row">
                        <div>
                            <h2 style="margin:0">{{ $tenant->name }}</h2>
                            <div class="small muted">
                                {{ $tenant->products_count }} menu aktif ·
                                {{ $tenant->revenue_share_applies ? 'bagi hasil 80:20' : 'tanpa bagi hasil (milik pengelola)' }} ·
                                {{ $tenant->is_active ? 'aktif' : 'nonaktif' }}
                            </div>
                        </div>
                        <a class="btn btn-ghost btn-sm" href="{{ route('pengelola.menu', ['gerai' => $tenant->id]) }}">Lihat menu</a>
                    </div>

                    <details class="inline-form">
                        <summary>Ubah gerai</summary>
                        <form method="post" action="{{ route('pengelola.gerai.update', $tenant) }}" class="stack" style="margin-top:.5rem">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $tenant->name }}" aria-label="Nama gerai" required>
                            <label class="small" style="font-weight:400"><input type="checkbox" name="is_active" value="1" @checked($tenant->is_active)> Aktif (tampil di menu pelanggan)</label>
                            <label class="small" style="font-weight:400"><input type="checkbox" name="revenue_share_applies" value="1" @checked($tenant->revenue_share_applies)> Bagi hasil 80:20 berlaku (berlaku untuk pembayaran berikutnya)</label>
                            <button class="btn btn-sm" type="submit">Simpan</button>
                        </form>
                    </details>

                    <h3 style="margin-top:.8rem">Akun</h3>
                    @forelse ($tenant->users as $account)
                        <div class="row small" style="margin:.3rem 0">
                            <span>{{ $account->name }} · {{ $account->email }} @unless ($account->is_active) <span class="badge badge-off">nonaktif</span> @endunless</span>
                            <span class="row-wrap">
                                <details class="inline-form">
                                    <summary>Ganti sandi</summary>
                                    <form method="post" action="{{ route('pengelola.akun.sandi', $account) }}" class="row" style="margin-top:.4rem">
                                        @csrf
                                        <input type="text" name="password" minlength="8" placeholder="sandi baru" aria-label="Kata sandi baru" required>
                                        <button class="btn btn-sm" type="submit">Simpan</button>
                                    </form>
                                </details>
                                <form method="post" action="{{ route('pengelola.akun.aktif', $account) }}">
                                    @csrf
                                    <button class="btn btn-ghost btn-sm" type="submit">{{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                            </span>
                        </div>
                    @empty
                        <p class="small muted">Belum ada akun.</p>
                    @endforelse
                    <details class="inline-form">
                        <summary class="small">+ Tambah akun gerai</summary>
                        <form method="post" action="{{ route('pengelola.gerai.akun', $tenant) }}" class="stack" style="margin-top:.4rem">
                            @csrf
                            <input type="text" name="account_name" placeholder="Nama penjaga" aria-label="Nama" required>
                            <input type="email" name="email" placeholder="Email" aria-label="Email" required>
                            <input type="text" name="password" minlength="8" placeholder="Kata sandi (min. 8)" aria-label="Kata sandi" required>
                            <button class="btn btn-sm" type="submit">Tambah akun</button>
                        </form>
                    </details>
                </div>
            @endforeach
        </div>

        <form method="post" action="{{ route('pengelola.gerai.store') }}" class="card stack sticky-side">
            @csrf
            <h2>Gerai baru</h2>
            <div class="field"><label for="g-name">Nama gerai</label><input id="g-name" name="name" type="text" value="{{ old('name') }}" required></div>
            <label class="small" style="font-weight:400"><input type="checkbox" name="revenue_share_applies" value="1" checked> Bagi hasil 80:20 berlaku</label>
            <h3>Akun pertama</h3>
            <div class="field"><label for="g-acc">Nama penjaga</label><input id="g-acc" name="account_name" type="text" value="{{ old('account_name') }}" required></div>
            <div class="field"><label for="g-email">Email</label><input id="g-email" name="email" type="email" value="{{ old('email') }}" required></div>
            <div class="field"><label for="g-pass">Kata sandi (min. 8)</label><input id="g-pass" name="password" type="text" minlength="8" required></div>
            <button class="btn btn-block" type="submit">Buat gerai</button>
        </form>
    </div>
@endsection
