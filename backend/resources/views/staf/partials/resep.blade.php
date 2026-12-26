{{-- Baris resep: bahan + jumlah per porsi. $current = [ingredient_id => quantity]. Baris tambahan lewat JavaScript; tanpa itu selalu ada dua baris kosong. --}}
<h3>Resep per porsi</h3>
@if ($ingredients->isEmpty())
    <p class="small muted">Tidak wajib. Kalau stok bahannya mau dihitung, <a href="{{ route('gerai.bahan.index') }}">tambah bahan baku</a> dulu.</p>
@else
    <p class="small muted">Tidak wajib. Isi kalau stok bahannya mau berkurang otomatis setiap kali terjual.</p>
    @php($rows = collect(old('recipe') ?? collect($current)->map(fn ($qty, $id) => ['ingredient_id' => $id, 'quantity' => $qty])->values()->all())->filter(fn ($row) => filled($row['ingredient_id'] ?? null) || filled($row['quantity'] ?? null))->values())
    @if ($errors->has('recipe.*'))
        <div class="error-text" tabindex="-1" data-galat>✕ {{ $errors->first('recipe.*') }}</div>
    @endif
    <div data-resep>
        @for ($i = 0; $i < $rows->count() + 2; $i++)
            <div class="row pair">
                <select name="recipe[{{ $i }}][ingredient_id]" aria-label="Bahan {{ $i + 1 }}" class="grow-2">
                    <option value="">Pilih bahan</option>
                    @foreach ($ingredients as $ingredient)
                        <option value="{{ $ingredient->id }}" @selected(($rows[$i]['ingredient_id'] ?? null) == $ingredient->id)>{{ $ingredient->name }} ({{ $ingredient->unit }})</option>
                    @endforeach
                </select>
                <input type="number" name="recipe[{{ $i }}][quantity]" min="1" placeholder="jumlah" value="{{ $rows[$i]['quantity'] ?? '' }}" aria-label="Jumlah bahan {{ $i + 1 }} per porsi" class="grow">
            </div>
        @endfor
    </div>
    <button class="btn btn-ghost btn-sm" type="button" data-resep-tambah hidden>+ Tambah bahan</button>
    <script>
        (function () {
            var list = document.querySelector('[data-resep]');
            var button = document.querySelector('[data-resep-tambah]');
            button.hidden = false;
            button.addEventListener('click', function () {
                var number = list.children.length;
                var row = list.lastElementChild.cloneNode(true);
                row.querySelectorAll('select, input').forEach(function (field) {
                    field.name = field.name.replace(/\d+/, number);
                    field.setAttribute('aria-label', field.getAttribute('aria-label').replace(/\d+/, number + 1));
                    field.value = '';
                });
                list.appendChild(row);
                row.querySelector('select').focus();
            });
        })();
    </script>
@endif
