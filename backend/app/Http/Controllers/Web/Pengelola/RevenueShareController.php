<?php

namespace App\Http\Controllers\Web\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantOrder;
use App\Services\SettlementService;
use App\Support\Csv;
use App\Support\Period;
use App\Support\StatementCsv;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengelola: sales and the 80:20 revenue share per gerai for a chosen period.
 * The bar has no revenue share and is listed separately.
 */
class RevenueShareController extends Controller
{
    public function index(Request $request, SettlementService $settlementService): View
    {
        $period = Period::fromRequest($request);

        return view('staf.pengelola', [
            'summary' => $this->withEveryGerai($settlementService->summary($period['from'], $period['to'])),
            'period' => $period,
        ]);
    }

    /**
     * The same recap as a file, so nothing has to be copied from receipts again.
     */
    public function export(Request $request, SettlementService $settlementService): StreamedResponse
    {
        $period = Period::fromRequest($request);
        $summary = $this->withEveryGerai($settlementService->summary($period['from'], $period['to']));
        $filename = 'bagi-hasil-gmfs-'.$period['from'].'-sampai-'.$period['to'].'.csv';

        return response()->streamDownload(function () use ($summary, $period): void {
            $out = fopen('php://output', 'w');
            fwrite($out, Csv::BOM);
            fputcsv($out, ['Dari', 'Sampai', 'Gerai', 'Skema', 'Pesanan', 'Penjualan', 'Hak gerai 80%', 'Pengelola 20%'], ';');

            foreach ([...$summary['rows'], ...$summary['exempt_rows']] as $row) {
                fputcsv($out, [
                    $period['from'],
                    $period['to'],
                    Csv::safeCell($row['tenant_name']),
                    $row['revenue_share_applies'] ? '80:20' : 'tanpa bagi hasil',
                    $row['order_count'],
                    $row['gross_amount'],
                    $row['revenue_share_applies'] ? $row['tenant_share'] : '',
                    $row['revenue_share_applies'] ? $row['platform_fee'] : '',
                ], ';');
            }

            $totals = $summary['totals'];
            fputcsv($out, [$period['from'], $period['to'], 'Total gerai', '80:20', $totals['order_count'], $totals['gross_amount'], $totals['tenant_share'], $totals['platform_fee']], ';');

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Fitur tambahan DM-23: the orders behind one recap row, so a disputed amount can
     * be checked line by line.
     */
    public function tenant(Request $request, Tenant $tenant, SettlementService $settlementService): View
    {
        $period = Period::fromRequest($request);

        return view('staf.pengelola.rincian', [
            'tenant' => $tenant,
            'period' => $period,
            'orders' => $settlementService->statement(TenantOrder::query()->visibleTo($request->user())->where('tenant_id', $tenant->id), $period['from'], $period['to']),
        ]);
    }

    public function exportTenant(Request $request, Tenant $tenant, SettlementService $settlementService): StreamedResponse
    {
        $period = Period::fromRequest($request);

        return StatementCsv::download(
            $tenant,
            $period,
            $settlementService->statement(TenantOrder::query()->visibleTo($request->user())->where('tenant_id', $tenant->id), $period['from'], $period['to']),
        );
    }

    /**
     * Add active gerai without a sale as a zero row: a missing row would leave the
     * pengelola guessing whether the gerai sold nothing or was left out. Amounts
     * stay the stored values from SettlementService.
     *
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    private function withEveryGerai(array $summary): array
    {
        $listed = array_column([...$summary['rows'], ...$summary['exempt_rows']], 'tenant_id');

        $missing = Tenant::query()
            ->where('is_active', true)
            ->whereNotIn('id', $listed)
            ->get(['id', 'name', 'revenue_share_applies'])
            ->map(fn (Tenant $tenant): array => [
                'tenant_id' => $tenant->id,
                'tenant_name' => $tenant->name,
                'revenue_share_applies' => $tenant->revenue_share_applies,
                'order_count' => 0,
                'gross_amount' => 0,
                'tenant_share' => 0,
                'platform_fee' => 0,
            ]);

        foreach (['rows' => true, 'exempt_rows' => false] as $key => $applies) {
            $summary[$key] = collect($summary[$key])
                ->concat($missing->where('revenue_share_applies', $applies))
                ->sortBy('tenant_name')
                ->values()
                ->all();
        }

        return $summary;
    }
}
