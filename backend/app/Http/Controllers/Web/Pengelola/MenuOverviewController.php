<?php

namespace App\Http\Controllers\Web\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengelola: read-only view of every gerai's menu and stock. Only the gerai
 * itself can change its menu (decision 11 Dec 2026).
 */
class MenuOverviewController extends Controller
{
    public function index(Request $request, InventoryService $inventory): View
    {
        $tenants = Tenant::query()->orderBy('name')->get(['id', 'name']);
        $tenantId = $request->integer('gerai') ?: $tenants->first()?->id;
        $tenant = Tenant::query()
            ->with([
                'products' => fn ($query) => $query->with(['category', 'ingredients', 'addons'])->orderByDesc('is_active')->orderBy('name'),
                'ingredients' => fn ($query) => $query->orderBy('name'),
            ])
            ->find($tenantId);

        return view('staf.pengelola.menu', [
            'tenants' => $tenants,
            'tenant' => $tenant,
            'portions' => $tenant ? $inventory->portions($tenant->products) : [],
        ]);
    }
}
