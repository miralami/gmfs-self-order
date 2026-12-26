@extends('layouts.staf')

@section('title', $product->exists ? 'Ubah '.$product->name : 'Menu baru')
@section('area', 'Penyewa gerai')

@section('isi')
    <a href="{{ route('gerai.menu.index') }}">‹ Kembali ke daftar menu</a>
    <h1 class="mt">{{ $product->exists ? 'Ubah menu' : 'Menu baru' }}</h1>

    @if ($errors->any())
        <div class="alert alert-err narrow" role="alert">✕ Belum tersimpan. Perbaiki bagian yang ditandai.</div>
    @endif

    <form method="post" action="{{ $product->exists ? route('gerai.menu.update', $product) : route('gerai.menu.store') }}" enctype="multipart/form-data" class="card stack narrow" novalidate>
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif

        <div class="field">
            <label for="name">Nama menu</label>
            <input id="name" name="name" type="text" value="{{ old('name', $product->name) }}" @error('name') aria-invalid="true" @enderror required>
            @include('staf.partials.galat', ['name' => 'name'])
        </div>
        <div class="field">
            <label for="description">Keterangan (opsional)</label>
            <textarea id="description" name="description" maxlength="500">{{ old('description', $product->description) }}</textarea>
        </div>
        <div class="field">
            <label for="photo">Foto (opsional)</label>
            <div class="foto-isian">
                <img id="photo-preview" class="foto-besar" src="{{ $product->photoUrl() }}" alt="Foto menu" @if (! $product->photoUrl()) hidden @endif>
                <div>
                    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-note">
                    <p class="small muted" id="photo-note">JPG, PNG, atau WebP. Foto dari ponsel dikecilkan otomatis. Tanpa foto, menu tampil dengan gambar garis.</p>
                    @if ($product->photoUrl())
                        <label class="plain"><input type="checkbox" name="remove_photo" value="1"> Hapus foto ini</label>
                    @endif
                </div>
            </div>
            @include('staf.partials.galat', ['name' => 'photo'])
        </div>
        <div class="row row-top row-fold">
            <div class="field grow">
                <label for="price">Harga</label>
                <div class="rp"><input id="price" name="price" type="number" min="1" inputmode="numeric" value="{{ old('price', $product->price) }}" placeholder="mis. 25000" @error('price') aria-invalid="true" @enderror required></div>
                @include('staf.partials.galat', ['name' => 'price'])
            </div>
            <div class="field grow">
                <label for="category_id">Kategori</label>
                <select id="category_id" name="category_id">
                    <option value="">Tanpa kategori</option>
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

        <button class="btn btn-block btn-lg" type="submit">Simpan</button>
    </form>

    @if ($product->exists && $product->is_active)
        <form method="post" action="{{ route('gerai.menu.arsip', $product) }}" class="narrow" data-confirm="Arsipkan {{ $product->name }}? Menu ini tidak tampil lagi di pelanggan; riwayat pesanan tetap aman.">
            @csrf
            <button class="btn btn-ghost btn-block" type="submit">Arsipkan menu ini</button>
        </form>
    @endif

    <script>
        // Kecilkan foto sebelum dikirim: hemat kuota dan lolos batas unggah PHP (2 MB).
        (function () {
            var input = document.getElementById('photo');
            var preview = document.getElementById('photo-preview');
            var submit = input.form.querySelector('button[type=submit]');
            input.addEventListener('change', function () {
                var file = input.files[0];
                if (!file) { return; }
                var image = new Image();
                image.onload = function () {
                    preview.src = image.src;
                    preview.hidden = false;
                    var scale = Math.min(1, 1200 / Math.max(image.naturalWidth, image.naturalHeight));
                    if ((scale === 1 && file.size < 1500000) || !window.DataTransfer) { return; }
                    submit.disabled = true;
                    var canvas = document.createElement('canvas');
                    canvas.width = Math.round(image.naturalWidth * scale);
                    canvas.height = Math.round(image.naturalHeight * scale);
                    var context = canvas.getContext('2d');
                    context.fillStyle = '#fff';
                    context.fillRect(0, 0, canvas.width, canvas.height);
                    context.drawImage(image, 0, 0, canvas.width, canvas.height);
                    canvas.toBlob(function (blob) {
                        if (blob) {
                            var transfer = new DataTransfer();
                            transfer.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
                            input.files = transfer.files;
                        }
                        submit.disabled = false;
                    }, 'image/jpeg', 0.85);
                };
                image.src = URL.createObjectURL(file);
            });
        })();
    </script>
@endsection
