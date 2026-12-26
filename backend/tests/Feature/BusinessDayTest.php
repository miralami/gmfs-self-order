<?php

namespace Tests\Feature;

use App\Models\Checkout;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use App\Services\SettlementService;
use App\Support\BusinessDay;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesKiosk;
use Tests\TestCase;

/**
 * GMFS is open from 17.00 past midnight, so the hour at which a recap day
 * changes is a setting (RECAP_DAY_START_HOUR). 0 keeps the calendar day.
 */
class BusinessDayTest extends TestCase
{
    use CreatesKiosk;
    use RefreshDatabase;

    private function staff(string $role, ?int $tenantId = null): User
    {
        return User::query()->firstOrCreate(
            ['email' => $role.'@example.test'],
            ['tenant_id' => $tenantId, 'name' => ucfirst($role), 'password' => 'password', 'role' => $role],
        );
    }

    private function paidAt(int $productId, string $time): Checkout
    {
        Carbon::setTestNow(Carbon::parse($time, 'Asia/Jakarta'));
        $checkout = app(CheckoutService::class)->create([['product_id' => $productId, 'quantity' => 1]], (string) Str::uuid(), Checkout::METHOD_CASH, 4)['checkout'];
        app(PaymentService::class)->confirmCash($checkout, $this->staff('cashier'));

        return $checkout;
    }

    private function gross(string $day): int
    {
        return app(SettlementService::class)->summary($day, $day)['totals']['gross_amount'];
    }

    /**
     * @return array<string, array{0: int, 1: string, 2: string}>
     */
    public static function boundaries(): array
    {
        return [
            'default, before midnight' => [0, '2026-12-19 23:59:59', '2026-12-19'],
            'default, midnight' => [0, '2026-12-20 00:00:00', '2026-12-20'],
            '05.00, busy hour after midnight' => [5, '2026-12-20 00:30:00', '2026-12-19'],
            '05.00, last second of the night' => [5, '2026-12-20 04:59:59', '2026-12-19'],
            '05.00, first second of the new day' => [5, '2026-12-20 05:00:00', '2026-12-20'],
            '05.00, opening time' => [5, '2026-12-20 17:00:00', '2026-12-20'],
        ];
    }

    #[DataProvider('boundaries')]
    public function test_a_payment_counts_for_exactly_one_recap_day(int $hour, string $paidAt, string $day): void
    {
        config(['kiosk.recap_day_start_hour' => $hour]);
        [, , $product] = $this->tenantWithProduct(price: 50000);
        $this->paidAt($product->id, $paidAt);

        $previous = Carbon::parse($day)->subDay()->toDateString();
        $next = Carbon::parse($day)->addDay()->toDateString();

        $this->assertSame([0, 50000, 0], [$this->gross($previous), $this->gross($day), $this->gross($next)]);
        $this->assertSame($day, BusinessDay::today()->toDateString());
    }

    public function test_history_summary_and_gerai_revenue_use_the_same_day_as_the_recap(): void
    {
        config(['kiosk.recap_day_start_hour' => 5]);
        [$tenant, , $product] = $this->tenantWithProduct(price: 50000);
        $checkout = $this->paidAt($product->id, '2026-12-20 01:30');
        $operator = $this->staff('operator');
        $day = ['dari' => '2026-12-19', 'sampai' => '2026-12-19'];
        $next = ['dari' => '2026-12-20', 'sampai' => '2026-12-20'];

        foreach ([[], ['status' => 'paid']] as $filter) {
            $this->actingAs($operator)->get(route('pengelola.pesanan', [...$day, ...$filter]))->assertSee($checkout->order_code);
            $this->actingAs($operator)->get(route('pengelola.pesanan', [...$next, ...$filter]))->assertDontSee($checkout->order_code);
        }

        // Still the same night, so "hari ini" is the evening the gerai opened.
        $this->actingAs($operator)->get(route('pengelola.index'))
            ->assertViewHas('paidCount', 1)
            ->assertViewHas('period', fn (array $period): bool => $period['from'] === '2026-12-19');
        $this->actingAs($this->staff('tenant_manager', $tenant->id))->get(route('gerai.index', $day))
            ->assertViewHas('revenue', fn (array $revenue): bool => $revenue['gross_amount'] === 50000);
    }

    public function test_the_week_changes_after_sunday_night_ends(): void
    {
        config(['kiosk.recap_day_start_hour' => 5]);

        // Monday 02.00 still belongs to Sunday night, so to the week before.
        Carbon::setTestNow(Carbon::parse('2026-12-21 02:00', 'Asia/Jakarta'));
        $this->assertSame('2026-12-14', Period::fromRequest(new Request)['from']);

        Carbon::setTestNow(Carbon::parse('2026-12-21 05:00', 'Asia/Jakarta'));
        $this->assertSame('2026-12-21', Period::fromRequest(new Request)['from']);
    }

    public function test_the_pages_state_the_hour_only_when_it_is_not_midnight(): void
    {
        $operator = $this->staff('operator');

        $this->actingAs($operator)->get(route('pengelola.bagi-hasil'))->assertDontSee('hari berikutnya');

        config(['kiosk.recap_day_start_hour' => 5]);
        $this->actingAs($operator)->get(route('pengelola.bagi-hasil'))
            ->assertSee('Satu hari dihitung dari pukul 05.00 sampai 05.00 WIB hari berikutnya');
    }

    public function test_an_hour_outside_the_clock_is_refused(): void
    {
        config(['kiosk.recap_day_start_hour' => 24]);

        $this->expectException(\InvalidArgumentException::class);
        BusinessDay::startHour();
    }
}
