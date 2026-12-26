@extends('layouts.staf')

@section('title', 'Akun staf')
@section('area', 'Pengelola')

@section('isi')
    <h1>Akun kasir dan pengelola</h1>
    <p class="muted">Akun penjaga gerai ada di <a href="{{ route('pengelola.gerai.index') }}">Daftar gerai</a>.</p>

    @if ($errors->any())
        <div class="alert alert-err" role="alert">✕ {{ $errors->first() }}</div>
    @endif

    <div class="layout-menu">
        <div class="daftar">
            @foreach ($accounts as $account)
                <article @class(['daftar-baris', 'daftar-mati' => ! $account->is_active])>
                    <div class="daftar-isi">
                        <div>
                            <strong class="daftar-nama">{{ $account->name }}</strong>
                            <div class="anywhere">{{ $account->role === 'cashier' ? 'Kasir' : 'Pengelola' }} · {{ $account->email }}</div>
                        </div>
                    </div>
                    <div class="daftar-status"><span class="badge {{ $account->is_active ? 'badge-ok' : 'badge-off' }}">{{ $account->is_active ? '✓ Aktif' : 'Nonaktif' }}</span></div>
                    <div class="daftar-aksi">
                        @unless ($account->is(auth()->user()))
                            @include('staf.partials.akun-aktif')
                        @endunless
                    </div>
                    <div class="daftar-kaki">@include('staf.partials.ganti-sandi')</div>
                </article>
            @endforeach
        </div>

        <form method="post" action="{{ route('pengelola.akun.store') }}" class="card stack sticky-side">
            @csrf
            <h2>Akun baru</h2>
            <div class="field"><label for="a-name">Nama</label><input id="a-name" name="name" type="text" value="{{ old('name') }}" required>@include('staf.partials.galat', ['name' => 'name'])</div>
            <div class="field"><label for="a-email">Email</label><input id="a-email" name="email" type="email" value="{{ old('email') }}" required>@include('staf.partials.galat', ['name' => 'email'])</div>
            <div class="field">
                <label for="a-role">Peran</label>
                <select id="a-role" name="role">
                    <option value="cashier">Kasir</option>
                    <option value="operator" @selected(old('role') === 'operator')>Pengelola</option>
                </select>
            </div>
            <div class="field"><label for="a-pass">Kata sandi, minimal 8 karakter</label><input id="a-pass" name="password" type="text" minlength="8" autocomplete="off" required>@include('staf.partials.galat', ['name' => 'password'])</div>
            <button class="btn btn-block" type="submit">Buat akun</button>
        </form>
    </div>
@endsection
