{{-- Baris resep: bahan + jumlah per porsi. $current = [ingredient_id => quantity]. --}}
<h3>Resep per porsi</h3>
<p class="small muted">Kosongkan kalau tidak memakai stok bahan. Jumlah ditulis dalam satuan bahannya (gram, ml, pcs).</p>
@php($rows = collect($current)->map(fn ($qty, $id) => ['ingredient_id' => $id, 'quantity' => $qty])->values()->all())
@for ($i = 0; $i < max(count($rows) + 2, 3); $i++)
    <div class="row" style="margin-bottom:.5rem">
        <select name="recipe[{{ $i }}][ingredient_id]" aria-label="Bahan {{ $i + 1 }}" style="flex:2">
            <option value="">(tidak ada)</option>
            @foreach ($ingredients as $ingredient)
                <option value="{{ $ingredient->id }}" @selected(($rows[$i]['ingredient_id'] ?? null) == $ingredient->id)>{{ $ingredient->name }} ({{ $ingredient->unit }})</option>
            @endforeach
        </select>
        <input type="number" name="recipe[{{ $i }}][quantity]" min="1" placeholder="jumlah" value="{{ $rows[$i]['quantity'] ?? '' }}" aria-label="Jumlah bahan {{ $i + 1 }}" style="flex:1">
    </div>
@endfor
@if ($ingredients->isEmpty())
    <p class="small">Belum ada bahan. <a href="{{ route('gerai.bahan.index') }}">Tambah bahan baku</a> dulu.</p>
@endif
