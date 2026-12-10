<?php

namespace App\Http\Controllers\Web\Pengelola;

use App\Http\Controllers\Controller;
use App\Services\SettlementService;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
            'summary' => $settlementService->summary($period['from'], $period['to']),
            'period' => $period,
        ]);
    }
}
