<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\IdempotencyConflictException;
use App\Exceptions\PaymentGatewayException;
use App\Exceptions\PaymentStateException;
use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Category;
use App\Models\Checkout;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\InventoryService;
use App\Services\MenuPhotoService;
use App\Services\PaymentService;
use App\Support\GeraiCount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Customer pages: table, catalog, one cart across gerai, payment, status.
 *
 * The cart lives in the server session as lines keyed by product + add-ons,
 * e.g. "12" or "12+3,5" => {product_id, addon_ids, quantity}. Prices, totals,
 * gerai and stock always come from CartService, never from the browser.
 */
class CustomerController extends Controller
{
    private const CART = 'keranjang';

    private const TABLE = 'meja';

    private const TOKEN = 'token_pesanan';

    private const TOUCHED = 'keranjang_diubah';

    private const ORDERS = 'pesanan_saya';

    /** Set when the table was typed on the start page: a tablet or kiosk many people use. */
    private const SHARED = 'perangkat_bersama';

    public function home(Request $request): View
    {
        $changing = $request->boolean('ganti') && $request->session()->has(self::TABLE);

        return view('pelanggan.beranda', [
            'changing' => $changing,
            'tableNumber' => $changing ? $request->session()->get(self::TABLE) : null,
            'tableCount' => (int) config('kiosk.table_count'),
            'tenants' => Tenant::query()
                ->where('is_active', true)
                ->whereHas('products', fn ($query) => $query->where('is_active', true))
                ->orderByDesc('revenue_share_applies')
                ->orderBy('name')
                ->get(['id', 'name', 'revenue_share_applies']),
            'myOrders' => $this->myOrders($request),
        ]);
    }

    /**
     * The QR code on each table points here, e.g. /meja/12.
     */
    public function table(Request $request, int $number): View|RedirectResponse
    {
        abort_unless($number >= 1 && $number <= (int) config('kiosk.table_count'), 404);

        // Another table means another party: they never see the previous cart or orders.
        $previous = $request->session()->get(self::TABLE);
        if ($previous !== $number) {
            // Unless something is in the cart: then ask, instead of dropping it silently.
            if ($previous !== null && $request->session()->get(self::CART, []) !== []) {
                return view('pelanggan.pindah-meja', ['from' => $previous, 'to' => $number]);
            }
            $this->forgetCustomer($request);
        }

        $request->session()->forget(self::SHARED);
        $request->session()->put(self::TABLE, $number);

        return redirect()->route('menu');
    }

    /**
     * Tablet at the venue: the customer types the table number instead, which starts
     * a new order. With "ganti" the same customer only corrects the number.
     */
    public function chooseTable(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'meja' => ['required', 'integer', 'min:1', 'max:'.(int) config('kiosk.table_count')],
        ], [
            'meja.required' => 'Isi nomor meja dulu.',
            'meja.*' => 'Nomor meja di sini 1 sampai '.(int) config('kiosk.table_count').'.',
        ]);

        if (! ($request->boolean('ganti') && $request->session()->has(self::TABLE))) {
            $this->forgetCustomer($request);

            // "pindai": the question after scanning another table's QR code, so a phone.
            $request->boolean('pindai') ? $request->session()->forget(self::SHARED) : $request->session()->put(self::SHARED, true);
        }

        $request->session()->put(self::TABLE, (int) $data['meja']);

        return redirect()->route('menu');
    }

    /**
     * Fitur tambahan DM-21: a shared device goes back to the start page, empty, by
     * the button on the order page or after nobody touched it for a while.
     */
    public function finish(Request $request): RedirectResponse
    {
        $this->forgetCustomer($request);
        $request->session()->forget([self::TABLE, self::SHARED]);

        return redirect()->route('beranda');
    }

    private function forgetCustomer(Request $request): void
    {
        $request->session()->forget([self::CART, self::TOKEN, self::TOUCHED, self::ORDERS]);
    }

    public function menu(Request $request, CartService $cartService, InventoryService $inventory): View|RedirectResponse
    {
        if (! $request->session()->has(self::TABLE)) {
            return redirect()->route('beranda');
        }

        $categoryId = $request->integer('kategori') ?: null;
        $search = Str::limit(trim((string) $request->query('cari', '')), 60, '');

        $tenants = Tenant::query()
            ->where('is_active', true)
            ->with(['products' => fn ($query) => $query
                ->where('is_active', true)
                ->when($categoryId, fn ($inner) => $inner->where('category_id', $categoryId))
                ->with(['ingredients', 'category', 'addons' => fn ($addons) => $addons->where('is_active', true)])
                ->orderBy('name')])
            ->orderByDesc('revenue_share_applies')
            ->orderBy('name')
            ->get()
            ->filter(fn (Tenant $tenant): bool => $tenant->products->isNotEmpty());

        if ($search !== '') {
            // A match on the gerai name keeps its whole menu.
            $tenants = $tenants->each(function (Tenant $tenant) use ($search): void {
                if (! Str::contains($tenant->name, $search, ignoreCase: true)) {
                    $tenant->setRelation('products', $tenant->products->filter(fn (Product $product): bool => Str::contains($product->name, $search, ignoreCase: true))->values());
                }
            })->filter(fn (Tenant $tenant): bool => $tenant->products->isNotEmpty());
        }

        return view('pelanggan.menu', [
            'search' => $search,
            'tenants' => $tenants,
            'categories' => Category::query()->whereHas('products', fn ($query) => $query->where('is_active', true))->orderBy('sort_order')->orderBy('name')->get(),
            'categoryId' => $categoryId,
            'portions' => $inventory->portions($tenants->flatMap->products),
            'cart' => $this->cartQuote($request, $cartService),
            'myOrders' => $this->myOrders($request),
            'tableNumber' => $request->session()->get(self::TABLE),
        ]);
    }

    /**
     * Menu item with add-ons: the customer ticks the extras, then adds the line.
     */
    public function product(Request $request, Product $product, InventoryService $inventory): View|RedirectResponse
    {
        abort_unless($product->is_active && $product->tenant?->is_active, 404);

        if (! $request->session()->has(self::TABLE)) {
            return redirect()->route('beranda');
        }

        $product->load(['tenant', 'ingredients', 'addons' => fn ($query) => $query->where('is_active', true)->with('ingredients')->orderBy('name')]);

        return view('pelanggan.produk', [
            'product' => $product,
            'portion' => $inventory->portions([$product])[$product->id],
            'addonPortions' => $inventory->portions($product->addons),
            'tableNumber' => $request->session()->get(self::TABLE),
        ]);
    }

    /**
     * Fitur tambahan DM-18. Served through a route, so no public storage link is needed.
     */
    public function photo(Product $product, MenuPhotoService $photos): Response
    {
        $image = $photos->read($product->photo_path);
        abort_if($image === null, 404);

        return response($image, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function addToCart(Request $request, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'addon_ids' => ['sometimes', 'array', 'max:10'],
            'addon_ids.*' => ['integer'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $addonIds = collect($data['addon_ids'] ?? [])->map(fn ($id): int => (int) $id)->unique()->sort()->values()->all();
        $key = $data['product_id'].($addonIds === [] ? '' : '+'.implode(',', $addonIds));

        $cart = $request->session()->get(self::CART, []);
        $current = $cart[$key]['quantity'] ?? 0;
        $cart[$key] = [
            'product_id' => (int) $data['product_id'],
            'addon_ids' => $addonIds,
            'quantity' => $this->withinStock($request, $inventory, (int) $data['product_id'], $addonIds, min($current + (int) ($data['quantity'] ?? 1), 50)),
        ];

        $request->session()->put(self::CART, $cart);
        $request->session()->put(self::TOUCHED, now()->timestamp);

        return redirect()->to(route('menu').'#gerai-'.Product::query()->whereKey($data['product_id'])->value('tenant_id'));
    }

    /**
     * The asked number, or what the stock still allows for this line. Lines that share
     * an ingredient are checked together later, in the cart quote and at checkout.
     *
     * @param  array<int, int>  $addonIds
     */
    private function withinStock(Request $request, InventoryService $inventory, int $productId, array $addonIds, int $quantity): int
    {
        $left = $this->portionsLeft($inventory, $productId, $addonIds);

        if ($left === null || $left === 0 || $quantity <= $left) {
            return $quantity;
        }

        $name = Product::query()->whereKey($productId)->value('name');
        $request->session()->flash('warning', "{$name} tersisa {$left} porsi, jadi jumlahnya {$left}.");

        return $left;
    }

    /**
     * Portions the stock allows for one line on its own; null means no limit.
     *
     * @param  array<int, int>  $addonIds
     */
    private function portionsLeft(InventoryService $inventory, int $productId, array $addonIds): ?int
    {
        $product = Product::query()->with(['ingredients', 'addons' => fn ($query) => $query->whereIn('addons.id', $addonIds)->with('ingredients')])->findOrFail($productId);

        return collect([...$inventory->portions([$product]), ...$inventory->portions($product->addons)])
            ->pluck('portions')
            ->filter(fn (?int $portions): bool => $portions !== null)
            ->min();
    }

    public function updateCart(Request $request, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'line' => ['required', 'string', 'max:100'],
            'quantity' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $cart = $request->session()->get(self::CART, []);

        if (isset($cart[$data['line']])) {
            if ((int) $data['quantity'] === 0) {
                unset($cart[$data['line']]);
            } else {
                $line = $cart[$data['line']];
                $cart[$data['line']]['quantity'] = (int) $data['quantity'] > $line['quantity']
                    ? $this->withinStock($request, $inventory, $line['product_id'], $line['addon_ids'] ?? [], (int) $data['quantity'])
                    : (int) $data['quantity'];
            }
        }

        $request->session()->put(self::CART, $cart);
        $request->session()->put(self::TOUCHED, now()->timestamp);

        return $cart === []
            ? redirect()->route('menu')
            : redirect()->to(url()->previous(route('menu')).'#keranjang');
    }

    public function clearCart(Request $request): RedirectResponse
    {
        $request->session()->forget([self::CART, self::TOKEN, self::TOUCHED]);

        return redirect()->route('menu');
    }

    public function review(Request $request, CartService $cartService): View|RedirectResponse
    {
        $cart = $this->cartQuote($request, $cartService);

        if ($cart === null) {
            return $this->afterEmptyCart($request);
        }

        if ($cart['error'] !== null) {
            return redirect()->to(route('menu').'#keranjang');
        }

        // One token per review screen: a double submit replays the same checkout.
        if (! $request->session()->has(self::TOKEN)) {
            $request->session()->put(self::TOKEN, (string) Str::uuid());
        }

        return view('pelanggan.bayar', [
            'cart' => $cart,
            'tableNumber' => $request->session()->get(self::TABLE),
            'token' => $request->session()->get(self::TOKEN),
            'cashMinutes' => (int) config('kiosk.cash_checkout_ttl_minutes'),
            'qrisMinutes' => (int) config('kiosk.checkout_ttl_minutes'),
        ]);
    }

    public function place(
        Request $request,
        CheckoutService $checkoutService,
        PaymentService $paymentService,
    ): RedirectResponse {
        $data = $request->validate([
            'metode' => ['required', Rule::in([Checkout::METHOD_QRIS, Checkout::METHOD_CASH])],
            'token' => ['required', 'uuid'],
        ], [
            'metode.required' => 'Pilih dulu: QRIS atau tunai di kasir.',
        ]);

        $this->forgetIdleCart($request);

        $tableNumber = $request->session()->get(self::TABLE);
        $items = $this->cartItems($request);

        if ($tableNumber === null || $items === []) {
            return $this->afterEmptyCart($request);
        }

        try {
            ['checkout' => $checkout, 'replayed' => $replayed] = $checkoutService->create(
                $items,
                $data['token'],
                $data['metode'],
                (int) $tableNumber,
            );
        } catch (IdempotencyConflictException) {
            $request->session()->forget(self::TOKEN);

            return redirect()->route('pesanan.baru')
                ->withErrors(['metode' => 'Pesanan berubah. Periksa lagi, lalu kirim ulang.']);
        } catch (ValidationException $exception) {
            // Keep the cart: the customer decides what to change.
            return redirect()->to(route('menu').'#keranjang')
                ->withErrors(['keranjang' => collect($exception->errors())->flatten()->first()]);
        }

        $request->session()->forget([self::CART, self::TOKEN, self::TOUCHED]);
        $request->session()->put(self::ORDERS, collect($request->session()->get(self::ORDERS, []))
            ->prepend($checkout->reference)->unique()->take(5)->values()->all());

        if (! $replayed && $checkout->payment_method === Checkout::METHOD_QRIS) {
            $this->openQris($checkout, $paymentService);
        }

        return redirect()->route('pesanan.show', $checkout->reference);
    }

    /**
     * The browser's Back button after ordering opens the review page with nothing left
     * to review: show the order that was just made instead of an empty menu.
     */
    private function afterEmptyCart(Request $request): RedirectResponse
    {
        $latest = $this->myOrders($request)->first();

        return $latest === null
            ? redirect()->route('menu')
            : redirect()->route('pesanan.show', $latest->reference)->with('warning', 'Pesanan ini sudah dibuat. Untuk menambah, buat pesanan baru dari menu.');
    }

    public function show(Request $request, string $reference): View
    {
        $checkout = $this->findCheckout($reference);
        $checkout->load(['tenantOrders.tenant', 'items.addons']);

        $attempt = $checkout->latestAttempt();

        return view('pelanggan.pesanan', [
            'checkout' => $checkout,
            'attempt' => $attempt,
            'itemsByTenant' => $checkout->items->groupBy('tenant_id'),
            'shared' => $request->session()->has(self::SHARED),
        ]);
    }

    public function newQr(string $reference, PaymentService $paymentService): RedirectResponse
    {
        $checkout = $this->findCheckout($reference);
        $opened = $this->openQris($checkout, $paymentService);

        return $opened || $checkout->isCash()
            ? redirect()->route('pesanan.show', $checkout->reference)
            : redirect()->route('pesanan.show', $checkout->reference)->with('warning', 'QRIS masih belum bisa dipakai.');
    }

    /**
     * Fitur tambahan DM-24: pay the same order at the cashier when there is no QR.
     */
    public function payByCash(string $reference, PaymentService $paymentService): RedirectResponse
    {
        $checkout = $this->findCheckout($reference);
        $response = redirect()->route('pesanan.show', $checkout->reference);

        return $paymentService->switchToCash($checkout) === 'qr_open'
            ? $response->with('warning', 'Kode QRIS pesanan ini masih berlaku. Pindai kode itu, atau tunggu sampai waktunya habis.')
            : $response;
    }

    public function checkStatus(string $reference, PaymentService $paymentService): RedirectResponse
    {
        $checkout = $this->findCheckout($reference);
        $outcome = $paymentService->checkStatus($checkout);

        [$type, $message] = match ($outcome) {
            'paid', 'already_paid' => ['status', 'Pembayaran diterima.'],
            'gateway_error' => ['warning', 'Status belum bisa diperiksa. Coba lagi sebentar.'],
            default => ['warning', 'Pembayaran belum masuk. Kalau baru saja membayar, tunggu sebentar lalu cek lagi.'],
        };

        return redirect()->route('pesanan.show', $checkout->reference)->with($type, $message);
    }

    /**
     * The order page itself says that QRIS is unavailable; the technical reason goes to
     * the log. Offline demo: php artisan payments:demo-charge {reference} (README).
     */
    private function openQris(Checkout $checkout, PaymentService $paymentService): bool
    {
        if (! $paymentService->gatewayConfigured()) {
            Log::warning('QRIS tidak dibuat: MIDTRANS_SERVER_KEY kosong.', ['reference' => $checkout->reference]);

            return false;
        }

        try {
            $paymentService->startAttempt($checkout);
        } catch (PaymentStateException|PaymentGatewayException $exception) {
            Log::warning('QRIS tidak dibuat: '.$exception->getMessage(), ['reference' => $checkout->reference]);

            return false;
        }

        return true;
    }

    /**
     * Empty a cart nobody touched for a while (shared tablet, checklist SS1).
     */
    private function forgetIdleCart(Request $request): void
    {
        $touched = $request->session()->get(self::TOUCHED);
        $idleMinutes = (int) config('kiosk.cart_idle_minutes', 15);

        if ($touched === null || $request->session()->get(self::CART, []) === []) {
            return;
        }

        if (now()->timestamp - (int) $touched > $idleMinutes * 60) {
            $request->session()->forget([self::CART, self::TOKEN, self::TOUCHED]);
            $request->session()->now('warning', "Keranjang dikosongkan karena tidak dipakai lebih dari {$idleMinutes} menit.");
        }
    }

    /**
     * Orders placed from this browser in the last hours, so a customer who went
     * back to the menu can find the payment status again without a paper receipt.
     *
     * @return Collection<int, Checkout>
     */
    private function myOrders(Request $request): Collection
    {
        $references = $request->session()->get(self::ORDERS, []);

        if ($references === []) {
            return collect();
        }

        return Checkout::query()
            ->whereIn('reference', $references)
            ->where('created_at', '>=', now()->subHours(6))
            ->latest('id')
            ->get();
    }

    private function findCheckout(string $reference): Checkout
    {
        return Checkout::query()->whereReference($reference)->firstOrFail();
    }

    /**
     * @return array<int, array{product_id: int, quantity: int, addon_ids: array<int, int>}>
     */
    private function cartItems(Request $request): array
    {
        return collect($request->session()->get(self::CART, []))
            ->filter(fn ($line): bool => is_array($line))
            ->map(fn (array $line): array => [
                'product_id' => (int) $line['product_id'],
                'quantity' => (int) $line['quantity'],
                'addon_ids' => $line['addon_ids'] ?? [],
            ])
            ->values()
            ->all();
    }

    /**
     * Server-side quote of the session cart, grouped by gerai, or null when empty.
     *
     * Lines whose menu item was archived are dropped. A line that can no longer
     * be served (switched to habis, add-on habis, not enough stock) stays in the
     * cart with its reason, and payment is blocked until the customer changes it.
     *
     * @return array{groups: array<int, array{tenant_name: string, items: array<int, array<string, mixed>>, total: int}>, gerai_phrase: string, grand_total: int, count: int, error: string|null}|null
     */
    private function cartQuote(Request $request, CartService $cartService): ?array
    {
        $inventory = app(InventoryService::class);
        $this->forgetIdleCart($request);

        $cart = collect($request->session()->get(self::CART, []))->filter(fn ($line): bool => is_array($line));
        $activeIds = Product::query()->whereIn('id', $cart->pluck('product_id'))->where('is_active', true)->pluck('id')->all();
        $cart = $cart->filter(fn (array $line): bool => in_array($line['product_id'], $activeIds, true))->all();
        $request->session()->put(self::CART, $cart);

        if ($cart === []) {
            return null;
        }

        $lines = [];
        $error = null;

        foreach ($cart as $key => $line) {
            try {
                $quoted = $cartService->quote([$line])['items'][0];
                $quoted['error'] = null;
            } catch (ValidationException $exception) {
                $addonIds = $line['addon_ids'] ?? [];
                $product = Product::query()->with(['tenant:id,name', 'addons' => fn ($query) => $query->whereIn('addons.id', $addonIds)])->find($line['product_id']);
                $left = $product?->is_available ? $this->portionsLeft($inventory, $line['product_id'], $addonIds) : 0;
                $addonsAmount = (int) $product?->addons->sum('price');
                $quoted = [
                    'product_id' => $line['product_id'],
                    'product_name' => $product?->name,
                    'tenant_id' => $product?->tenant_id,
                    'tenant_name' => $product?->tenant?->name,
                    'unit_price' => $product?->price ?? 0,
                    'addons' => $product?->addons->map(fn (Addon $addon): array => ['name' => $addon->name, 'price' => $addon->price])->all() ?? [],
                    'addons_amount' => $addonsAmount,
                    'quantity' => $line['quantity'],
                    'line_total' => (($product?->price ?? 0) + $addonsAmount) * $line['quantity'],
                    'error' => $left > 0 && $left < $line['quantity'] ? "Tersisa {$left} porsi." : collect($exception->errors())->flatten()->first(),
                    'left' => $left > 0 && $left < $line['quantity'] ? $left : null,
                ];
                $error ??= $quoted['error'];
            }

            $quoted['key'] = (string) $key;
            $limit = $this->portionsLeft($inventory, $line['product_id'], $line['addon_ids'] ?? []);
            $quoted['full'] = $line['quantity'] >= min($limit ?? 50, 50);
            $lines[] = $quoted;
        }

        $lineError = $error !== null;

        // Each line may be fine alone and still be short together (two burgers + extra cheese).
        if ($error === null) {
            try {
                $cartService->quote($this->cartItems($request));
            } catch (ValidationException $exception) {
                $error = collect($exception->errors())->flatten()->first();
            }
        }

        $groups = collect($lines)
            ->groupBy('tenant_id')
            ->map(fn ($items): array => [
                'tenant_name' => $items->first()['tenant_name'],
                'items' => $items->values()->all(),
                'total' => $items->sum('line_total'),
            ])
            ->values()
            ->all();

        $shareFlags = Tenant::query()->whereIn('id', collect($lines)->pluck('tenant_id')->unique())->pluck('revenue_share_applies');

        return [
            'groups' => $groups,
            'gerai_phrase' => GeraiCount::phrase($shareFlags),
            'grand_total' => collect($lines)->sum('line_total'),
            'count' => collect($lines)->sum('quantity'),
            // The marked line already carries its own reason.
            'error' => $lineError ? 'Ubah dulu menu yang ditandai di atas, lalu lanjutkan.' : $error,
        ];
    }
}
