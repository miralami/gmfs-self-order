<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\IdempotencyConflictException;
use App\Exceptions\PaymentGatewayException;
use App\Exceptions\PaymentStateException;
use App\Http\Controllers\Controller;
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

    public function home(Request $request): View
    {
        return view('pelanggan.beranda', [
            'tableNumber' => $request->session()->get(self::TABLE),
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
    public function table(Request $request, int $number): RedirectResponse
    {
        abort_unless($number >= 1 && $number <= (int) config('kiosk.table_count'), 404);

        // Another table means another party: do not show them the previous orders.
        if ($request->session()->get(self::TABLE) !== $number) {
            $request->session()->forget(self::ORDERS);
        }

        $request->session()->put(self::TABLE, $number);

        return redirect()->route('menu');
    }

    /**
     * Tablet at the venue: the customer types the table number instead.
     */
    public function chooseTable(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'meja' => ['required', 'integer', 'min:1', 'max:'.(int) config('kiosk.table_count')],
        ], [
            'meja.required' => 'Isi nomor meja.',
            'meja.integer' => 'Nomor meja berupa angka.',
            'meja.min' => 'Nomor meja tidak dikenal.',
            'meja.max' => 'Nomor meja tidak dikenal.',
        ]);

        $request->session()->forget(self::ORDERS);
        $request->session()->put(self::TABLE, (int) $data['meja']);

        return redirect()->route('menu');
    }

    public function menu(Request $request, CartService $cartService, InventoryService $inventory): View|RedirectResponse
    {
        if (! $request->session()->has(self::TABLE)) {
            return redirect()->route('beranda');
        }

        $categoryId = $request->integer('kategori') ?: null;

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

        return view('pelanggan.menu', [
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

    public function addToCart(Request $request): RedirectResponse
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
            'quantity' => min($current + (int) ($data['quantity'] ?? 1), 50),
        ];

        $request->session()->put(self::CART, $cart);
        $request->session()->put(self::TOUCHED, now()->timestamp);

        return redirect()->to(route('menu').'#gerai-'.Product::query()->whereKey($data['product_id'])->value('tenant_id'));
    }

    public function updateCart(Request $request): RedirectResponse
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
                $cart[$data['line']]['quantity'] = (int) $data['quantity'];
            }
        }

        $request->session()->put(self::CART, $cart);
        $request->session()->put(self::TOUCHED, now()->timestamp);

        return redirect()->to(url()->previous(route('menu')).'#keranjang');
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
            return redirect()->route('menu');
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
            'metode.required' => 'Pilih metode pembayaran.',
        ]);

        $this->forgetIdleCart($request);

        $tableNumber = $request->session()->get(self::TABLE);
        $items = $this->cartItems($request);

        if ($tableNumber === null || $items === []) {
            return redirect()->route('menu');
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

    public function show(string $reference): View
    {
        $checkout = $this->findCheckout($reference);
        $checkout->load(['tenantOrders.tenant', 'items.addons']);

        $attempt = $checkout->latestAttempt();

        return view('pelanggan.pesanan', [
            'checkout' => $checkout,
            'attempt' => $attempt,
            'itemsByTenant' => $checkout->items->groupBy('tenant_id'),
            'gatewayConfigured' => app(PaymentService::class)->gatewayConfigured(),
        ]);
    }

    public function newQr(string $reference, PaymentService $paymentService): RedirectResponse
    {
        $checkout = $this->findCheckout($reference);
        $this->openQris($checkout, $paymentService);

        return redirect()->route('pesanan.show', $checkout->reference);
    }

    public function checkStatus(string $reference, PaymentService $paymentService): RedirectResponse
    {
        $checkout = $this->findCheckout($reference);
        $outcome = $paymentService->checkStatus($checkout);

        $message = match ($outcome) {
            'paid', 'already_paid' => 'Pembayaran diterima.',
            'gateway_error' => 'Status belum bisa diperiksa. Coba lagi sebentar.',
            default => 'Pembayaran belum diterima.',
        };

        return redirect()->route('pesanan.show', $checkout->reference)->with('status', $message);
    }

    private function openQris(Checkout $checkout, PaymentService $paymentService): void
    {
        if (! $paymentService->gatewayConfigured()) {
            session()->flash('payment_error', 'QRIS belum bisa dibuat karena kunci Midtrans sandbox belum diisi.');

            return;
        }

        try {
            $paymentService->startAttempt($checkout);
        } catch (PaymentStateException|PaymentGatewayException) {
            session()->flash('payment_error', 'QRIS belum bisa dibuat. Coba buat QR baru.');
        }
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
                $product = Product::query()->with('tenant:id,name')->find($line['product_id']);
                $quoted = [
                    'product_id' => $line['product_id'],
                    'product_name' => $product?->name,
                    'tenant_id' => $product?->tenant_id,
                    'tenant_name' => $product?->tenant?->name,
                    'unit_price' => $product?->price ?? 0,
                    'addons' => [],
                    'addons_amount' => 0,
                    'quantity' => $line['quantity'],
                    'line_total' => 0,
                    'error' => collect($exception->errors())->flatten()->first(),
                ];
                $error ??= $quoted['error'];
            }

            $quoted['key'] = (string) $key;
            $lines[] = $quoted;
        }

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
            'error' => $error,
        ];
    }
}
