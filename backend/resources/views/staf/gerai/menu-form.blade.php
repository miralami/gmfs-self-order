@extends('layouts.app')

@section('title', $product->exists ? 'Ubah '.$product->name : 'Menu baru')
@section('area', 'Dasbor gerai')
@section('main-class', 'wrap-narrow')

@section('content')
    <a href="{{ route('gerai.menu.index') }}">‹ Kembali ke daftar menu</a>
    <h1 style="margin-top:.5rem">{{ $product->exists ? 'Ubah menu' : 'Menu baru' }}</h1>

    @if ($errors->any())
        <div class="alert alert-err">✕ {{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ $product->exists ? route('gerai.menu.update', $product) : route('gerai.menu.store') }}" class="card stack">
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif

        <div class="field">
            <label for="name">Nama menu</label>
            <input id="name" name="name" type="text" value="{{ old('name', $product->name) }}" required>
        </div>
        <div class="field">
            <label for="description">Keterangan (opsional)</label>
            <textarea id="description" name="description" maxlength="500">{{ old('description', $product->description) }}</textarea>
        </div>
        <div class="row" style="align-items:flex-start">
            <div class="field" style="flex:1">
                <label for="price">Harga (rupiah)</label>
                <input id="price" name="price" type="number" min="0" inputmode="numeric" value="{{ old('price', $product->price) }}" required>
            </div>
            <div class="field" style="flex:1">
                <label for="category_id">Kategori</label>
                <select id="category_id" name="category_id">
                    <option value="">(tanpa kategori)</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @include('staf.partials.resep', ['current' => $product->exists ? $product->ingredients->pluck('pivot.quantity', 'id')->all() : []])

        <h3>Add-on yang ditawarkan</h3>
        @if ($addons->isEmpty())
            <p class="small muted">Belum ada add-on. <a href="{{ route('gerai.addon.index') }}">Buat add-on</a> dulu.</p>
        @else
            @php($chosen = old('addon_ids', $product->exists ? $product->addons->pluck('id')->all() : []))
            <div class="check-grid">
                @foreach ($addons as $addon)
                    <label>
                        <input type="checkbox" name="addon_ids[]" value="{{ $addon->id }}" @checked(in_array($addon->id, $chosen))>
                        {{ $addon->name }} (+@rupiah($addon->price))
                    </label>
                @endforeach
            </div>
        @endif

        <button class="btn btn-block" type="submit">Simpan</button>
    </form>
@endsection
