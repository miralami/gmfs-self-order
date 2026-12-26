<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\PaymentAttempt;
use App\Services\PaymentService;
use App\Support\OrderSearch;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Kasir: find a cash order by its code or table and confirm the payment.
 */
class CashierController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('cari', ''));

        $waiting = Checkout::query()
            ->where('payment_method', Checkout::METHOD_CASH)
            ->where('status', 'unpaid')
            ->where('expires_at', '>', now())
            ->tap(fn (Builder $query) => OrderSearch::apply($query, $search))
            ->with(['items.addons', 'tenantOrders.tenant:id,name'])
            ->oldest('expires_at')
            ->limit(50)
            ->get();

        $confirmed = PaymentAttempt::query()
            ->where('gateway', PaymentAttempt::GATEWAY_CASH)
            ->where('status', PaymentAttempt::STATUS_SETTLED)
            ->with(['checkout:id,order_code,table_number,total_amount', 'confirmedBy:id,name'])
            ->latest('settled_at')
            ->limit(10)
            ->get();

        return view('staf.kasir', [
            'waiting' => $waiting,
            'elsewhere' => $search === '' || $waiting->isNotEmpty() ? collect() : $this->notWaiting($search),
            'confirmed' => $confirmed,
            'search' => $search,
        ]);
    }

    /**
     * Orders the search does find, but that the cashier can no longer confirm, so the
     * answer is "sudah lunas 13.10" instead of only "tidak ada".
     *
     * @return Collection<int, Checkout>
     */
    private function notWaiting(string $search): Collection
    {
        return OrderSearch::apply(Checkout::query(), $search)
            ->where('created_at', '>=', now()->subDay())
            ->latest('id')
            ->limit(5)
            ->get();
    }

    public function confirm(Request $request, string $reference, PaymentService $paymentService): RedirectResponse
    {
        $checkout = Checkout::query()->whereReference($reference)->firstOrFail();

        $outcome = $paymentService->confirmCash($checkout, $request->user());

        [$type, $message] = match ($outcome) {
            'paid' => ['status', "Pembayaran {$checkout->order_code} sebesar ".Rupiah::format($checkout->total_amount).' dikonfirmasi. Pesanan diteruskan ke gerai.'],
            'already_paid' => ['warning', "Pesanan {$checkout->order_code} sudah lunas sebelumnya. Tidak ada yang diubah."],
            'expired' => ['warning', "Batas waktu pesanan {$checkout->order_code} sudah habis. Minta pelanggan memesan ulang."],
            default => ['warning', 'Pesanan ini tidak dibayar tunai.'],
        };

        return redirect()->route('kasir.index')->with($type, $message);
    }
}
