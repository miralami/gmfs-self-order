<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\IdempotencyConflictException;
use App\Exceptions\PaymentGatewayException;
use App\Exceptions\PaymentStateException;
use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Customer pages: table, catalog, one cart across gerai, payment, status.
 *
 * The cart lives in the server session as product id => quantity. Prices,
 * totals and gerai always come from CartService, never from the browser.
 */
class CustomerController extends Controller
{
    private const CART = 'keranjang';

    private const TABLE = 'meja';

    private const TOKEN = 'token_pesanan';

    private const TOUCHED = 'keranjang_diubah';

    public function home(Request $request): View
    {
        return view('pelanggan.beranda', [
            'tableNumber' => $request->session()->get(self::TABLE),
            'tableCount' => (int) config('kiosk.table_count'),
        ]);
    }

    /**
     * The QR code on each table points here, e.g. /meja/12.
     */
    public function table(Request $request, int $number): RedirectResponse
    {
        abort_unless($number >= 1 && $number <= (int) config('kiosk.table_count'), 404);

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

        $request->session()->put(self::TABLE, (int) $data['meja']);

        return redirect()->route('menu');
    }

    public function menu(Request $request, CartService $cartService): View|RedirectResponse
    {
        if (! $request->session()->has(self::TABLE)) {
            return redirect()->route('beranda');
        }

        $tenants = Tenant::query()
            ->where('is_active', true)
            ->with(['products' => fn ($query) => $query->where('is_active', true)->orderBy('name')])
            ->orderByDesc('revenue_share_applies')
            ->orderBy('name')
            ->get()
            ->filter(fn (Tenant $tenant): bool => $tenant->products->isNotEmpty());

        return view('pelanggan.menu', [
            'tenants' => $tenants,
            'cart' => $this->cartQuote($request, $cartService),
            'quantities' => $request->session()->get(self::CART, []),
            'tableNumber' => $request->session()->get(self::TABLE),
        ]);
    }

    public function addToCart(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
        ]);

        $cart = $request->session()->get(self::CART, []);
        $cart[$data['product_id']] = min(($cart[$data['product_id']] ?? 0) + 1, 50);
        $request->session()->put(self::CART, $cart);
        $request->session()->put(self::TOUCHED, now()->timestamp);

        return redirect()->to(route('menu').'#gerai-'.Product::query()->whereKey($data['product_id'])->value('tenant_id'));
    }

    public function updateCart(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $cart = $request->session()->get(self::CART, []);

        if ((int) $data['quantity'] === 0) {
            unset($cart[$data['product_id']]);
        } else {
            $cart[$data['product_id']] = (int) $data['quantity'];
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
        } catch (ValidationException) {
            return redirect()->route('menu')
                ->withErrors(['keranjang' => 'Ada menu yang sudah tidak tersedia. Periksa keranjang Anda.']);
        }

        $request->session()->forget([self::CART, self::TOKEN, self::TOUCHED]);

        if (! $replayed && $checkout->payment_method === Checkout::METHOD_QRIS) {
            $this->openQris($checkout, $paymentService);
        }

        return redirect()->route('pesanan.show', $checkout->reference);
    }

    public function show(string $reference): View
    {
        $checkout = $this->findCheckout($reference);
        $checkout->load(['tenantOrders.tenant', 'items']);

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

    private function findCheckout(string $reference): Checkout
    {
        return Checkout::query()->whereReference($reference)->firstOrFail();
    }

    /**
     * @return array<int, array{product_id: int, quantity: int}>
     */
    private function cartItems(Request $request): array
    {
        return collect($request->session()->get(self::CART, []))
            ->map(fn (int $quantity, int $productId): array => ['product_id' => $productId, 'quantity' => $quantity])
            ->values()
            ->all();
    }

    /**
     * Server-side quote of the session cart, grouped by gerai, or null when empty.
     * Products that were deactivated since they were added are dropped.
     *
     * @return array{groups: array<int, array{tenant_name: string, items: array<int, array<string, mixed>>, total: int}>, grand_total: int, count: int}|null
     */
    private function cartQuote(Request $request, CartService $cartService): ?array
    {
        $this->forgetIdleCart($request);

        $cart = $request->session()->get(self::CART, []);

        if ($cart === []) {
            return null;
        }

        $activeIds = Product::query()->whereIn('id', array_keys($cart))->where('is_active', true)->pluck('id')->all();
        $cart = array_intersect_key($cart, array_flip($activeIds));
        $request->session()->put(self::CART, $cart);

        if ($cart === []) {
            return null;
        }

        $quote = $cartService->quote($this->cartItems($request));

        $groups = collect($quote['items'])
            ->groupBy('tenant_id')
            ->map(fn ($items): array => [
                'tenant_name' => $items->first()['tenant_name'],
                'items' => $items->values()->all(),
                'total' => $items->sum('line_total'),
            ])
            ->values()
            ->all();

        return [
            'groups' => $groups,
            'grand_total' => $quote['grand_total'],
            'count' => array_sum($cart),
        ];
    }
}
