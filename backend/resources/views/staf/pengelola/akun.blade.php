@extends('layouts.staf')

@section('title', 'Akun staf')
@section('area', 'Pengelola')

@section('isi')
    <h1>Akun kasir dan pengelola</h1>
    <p class="muted">Akun gerai diatur di halaman Daftar gerai. Akun tidak dihapus, hanya dinonaktifkan.</p>

    @if ($errors->any())
        <div class="alert alert-err">✕ {{ $errors->first() }}</div>
    @endif

    <div class="layout-menu">
        <div class="card table-wrap">
            <table class="lipat">
                <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @foreach ($accounts as $account)
                        <tr @class(['row-off' => ! $account->is_active])>
                            <td data-l="Nama">{{ $account->name }}</td>
                            <td data-l="Email">{{ $account->email }}</td>
                            <td data-l="Peran">{{ $account->role === 'cashier' ? 'Kasir' : 'Pengelola' }}</td>
                            <td data-l="Status">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            <td data-l="Aksi">
                                <div class="row-wrap">
                                    <details class="inline-form">
                                        <summary class="small">Ganti sandi</summary>
                                        <form method="post" action="{{ route('pengelola.akun.sandi', $account) }}" class="row mt">
                                            @csrf
                                            <input type="text" name="password" minlength="8" placeholder="sandi baru" aria-label="Kata sandi baru" required>
                                            <button class="btn btn-sm" type="submit">Simpan</button>
                                        </form>
                                    </details>
                                    @unless ($account->is(auth()->user()))
                                        <form method="post" action="{{ route('pengelola.akun.aktif', $account) }}">
                                            @csrf
                                            <button class="btn btn-ghost btn-sm" type="submit">{{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="post" action="{{ route('pengelola.akun.store') }}" class="card stack sticky-side">
            @csrf
            <h2>Akun baru</h2>
            <div class="field"><label for="a-name">Nama</label><input id="a-name" name="name" type="text" value="{{ old('name') }}" required></div>
            <div class="field"><label for="a-email">Email</label><input id="a-email" name="email" type="email" value="{{ old('email') }}" required></div>
            <div class="field">
                <label for="a-role">Peran</label>
                <select id="a-role" name="role">
                    <option value="cashier">Kasir</option>
                    <option value="operator">Pengelola</option>
                </select>
            </div>
            <div class="field"><label for="a-pass">Kata sandi (min. 8)</label><input id="a-pass" name="password" type="text" minlength="8" required></div>
            <button class="btn btn-block" type="submit">Buat akun</button>
        </form>
    </div>
@endsection
