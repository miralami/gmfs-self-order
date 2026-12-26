<?php

namespace App\Http\Controllers\Web\Gerai;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Outlet;
use App\Models\Product;
use App\Services\InventoryService;
use App\Services\MenuPhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Gerai: its own menu items, their recipe and the add-ons offered on each.
 * "Hapus" archives (is_active = false) so past orders and the recap stay intact.
 */
class MenuController extends Controller
{
    public function __construct(private readonly MenuPhotoService $photos) {}

    public function index(Request $request, InventoryService $inventory): View
    {
        $tenantId = $request->user()->tenant_id;

        $products = Product::query()
            ->where('tenant_id', $tenantId)
            ->with(['category', 'ingredients', 'addons'])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('staf.gerai.menu', [
            'tenant' => $request->user()->tenant,
            'products' => $products,
            'portions' => $inventory->portions($products),
        ]);
    }

    public function create(Request $request): View
    {
        return view('staf.gerai.menu-form', $this->formData($request, new Product(['is_available' => true])));
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = $request->user()->tenant_id;
        $data = $this->validated($request);
        $photoPath = $request->hasFile('photo') ? $this->photos->store($request->file('photo')) : null;

        DB::transaction(function () use ($data, $tenantId, $photoPath): void {
            $outletId = Outlet::query()->where('tenant_id', $tenantId)->value('id')
                ?? Outlet::query()->create(['tenant_id' => $tenantId, 'name' => 'Outlet utama', 'is_active' => true])->id;

            $product = Product::query()->create([
                'tenant_id' => $tenantId,
                'outlet_id' => $outletId,
                'category_id' => $data['category_id'] ?? null,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'is_active' => true,
                'is_available' => true,
                'photo_path' => $photoPath,
            ]);

            $this->syncRecipeAndAddons($product, $data);
        });

        return redirect()->route('gerai.menu.index')->with('status', "Menu {$data['name']} ditambahkan.");
    }

    public function edit(Request $request, Product $product): View
    {
        Gate::authorize('kelola-gerai', $product);

        return view('staf.gerai.menu-form', $this->formData($request, $product->load(['ingredients', 'addons'])));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('kelola-gerai', $product);
        $data = $this->validated($request);

        $oldPhoto = $product->photo_path;
        $photoPath = match (true) {
            $request->hasFile('photo') => $this->photos->store($request->file('photo')),
            $request->boolean('remove_photo') => null,
            default => $oldPhoto,
        };

        DB::transaction(function () use ($product, $data, $photoPath): void {
            $product->update([
                'category_id' => $data['category_id'] ?? null,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'photo_path' => $photoPath,
            ]);

            $this->syncRecipeAndAddons($product, $data);
        });

        if ($photoPath !== $oldPhoto) {
            $this->photos->delete($oldPhoto);
        }

        return redirect()->route('gerai.menu.index')->with('status', "Menu {$product->name} disimpan. Harga baru berlaku untuk pesanan berikutnya.");
    }

    /**
     * The manual "habis" switch, independent of ingredient stock.
     */
    public function toggleAvailability(Product $product): RedirectResponse
    {
        Gate::authorize('kelola-gerai', $product);
        $product->update(['is_available' => ! $product->is_available]);

        return back()->with('status', $product->is_available ? "{$product->name} tersedia lagi." : "{$product->name} ditandai habis.");
    }

    public function toggleArchive(Product $product): RedirectResponse
    {
        Gate::authorize('kelola-gerai', $product);
        $product->update(['is_active' => ! $product->is_active]);

        return redirect()->route('gerai.menu.index')->with('status', $product->is_active ? "{$product->name} ditampilkan lagi." : "{$product->name} diarsipkan dan tidak tampil di menu pelanggan.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, Product $product): array
    {
        $tenantId = $request->user()->tenant_id;

        return [
            'product' => $product,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(),
            'ingredients' => Ingredient::query()->where('tenant_id', $tenantId)->where('is_active', true)->orderBy('name')->get(),
            'addons' => Addon::query()->where('tenant_id', $tenantId)->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $tenantId = $request->user()->tenant_id;

        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'price' => ['required', 'integer', 'min:1', 'max:10000000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=200,min_height=200,max_width=4096,max_height=4096'],
            'remove_photo' => ['nullable', 'boolean'],
            'recipe' => ['array'],
            'recipe.*.ingredient_id' => ['nullable', 'required_with:recipe.*.quantity', 'integer', Rule::exists('ingredients', 'id')->where('tenant_id', $tenantId)],
            'recipe.*.quantity' => ['nullable', 'required_with:recipe.*.ingredient_id', 'integer', 'min:1', 'max:100000'],
            'addon_ids' => ['array'],
            'addon_ids.*' => ['integer', Rule::exists('addons', 'id')->where('tenant_id', $tenantId)],
        ], [
            'name.required' => 'Isi nama menu.',
            'name.max' => 'Nama menu paling panjang 80 huruf, supaya muat di layar pelanggan.',
            'price.min' => 'Harga harus lebih dari Rp 0.',
            'price.max' => 'Harga paling besar Rp 10.000.000.',
            'photo.uploaded' => 'Foto gagal diunggah, biasanya karena ukurannya terlalu besar. Pilih foto di bawah 2 MB.',
            'photo.max' => 'Ukuran foto paling besar 5 MB.',
            'photo.image' => 'Pilih berkas foto JPG, PNG, atau WebP.',
            'photo.mimes' => 'Pilih berkas foto JPG, PNG, atau WebP.',
            'photo.dimensions' => 'Lebar dan tinggi foto harus antara 200 dan 4096 piksel.',
            'price.required' => 'Isi harga dalam rupiah.',
            'price.integer' => 'Harga berupa angka rupiah tanpa titik atau koma.',
            'recipe.*.quantity.required_with' => 'Isi jumlah per porsi untuk setiap bahan yang dipilih.',
            'recipe.*.ingredient_id.required_with' => 'Pilih bahannya, atau kosongkan jumlahnya.',
            'recipe.*.ingredient_id.exists' => 'Bahan itu bukan milik gerai ini.',
            'addon_ids.*.exists' => 'Add-on itu bukan milik gerai ini.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncRecipeAndAddons(Product $product, array $data): void
    {
        $recipe = collect($data['recipe'] ?? [])
            ->filter(fn (array $row): bool => ! empty($row['ingredient_id']) && ! empty($row['quantity']))
            ->mapWithKeys(fn (array $row): array => [(int) $row['ingredient_id'] => ['quantity' => (int) $row['quantity']]])
            ->all();

        $product->ingredients()->sync($recipe);
        $product->addons()->sync(array_map('intval', $data['addon_ids'] ?? []));
    }
}
