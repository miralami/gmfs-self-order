<?php

namespace Database\Seeders;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seed data for the GMFS pujasera.
 *
 * The 13 gerai names are the food brands on the GMFS cashier receipt of November
 * 2026 (field notes in the thesis folder, not in this repo). Aice, Shisa Bul-Bul
 * and Friendship Coffee Vodka are also on it, but count as the manager's own lines;
 * the cashier supervisor still has to confirm that (PLAN P-02).
 *
 * MENUS AND PRICES ARE PLACEHOLDERS that only fit the kind of food. They are not
 * the real menus of these businesses; replace them with the menu boards
 * photographed during the field observation (PLAN P0-02).
 * The bar has no 80:20 revenue share (Batasan 1).
 *
 * Demo accounts (password "password"): kasir@example.com, pengelola@example.com,
 * and <slug>@example.com for each gerai (the bar too, see PLAN PL-01).
 */
class TenantCatalogSeeder extends Seeder
{
    /**
     * @var array<int, array{name: string, slug: string, products: array<int, array{0: string, 1: int}>, revenue_share_applies?: bool}>
     */
    private array $tenants = [
        ['name' => 'Bakmi Lopui 93', 'slug' => 'bakmi-lopui-93', 'products' => [['Bakmi Ayam', 30000], ['Bakmi Pangsit', 35000]]],
        ['name' => 'Bakso & Seblak Gemoy', 'slug' => 'bakso-seblak-gemoy', 'products' => [['Bakso Kuah', 28000], ['Seblak Komplit', 25000]]],
        ['name' => 'Chicken Panic', 'slug' => 'chicken-panic', 'products' => [['Ayam Geprek', 27000], ['Ayam Geprek Keju', 32000]]],
        ['name' => 'Fure Sushi', 'slug' => 'fure-sushi', 'products' => [['Salmon Roll', 45000], ['Chicken Katsu Roll', 38000]]],
        ['name' => 'Jiang Nan Chinese Food', 'slug' => 'jiang-nan-chinese-food', 'products' => [['Nasi Goreng Seafood', 42000], ['Kwetiau Goreng', 40000], ['Sapi Lada Hitam', 55000]]],
        ['name' => 'Juara Steak', 'slug' => 'juara-steak', 'products' => [['Sirloin Steak', 75000], ['Chicken Steak', 45000]]],
        ['name' => 'Mala Xiang Guo', 'slug' => 'mala-xiang-guo', 'products' => [['Mala Sapi', 60000], ['Mala Sayur', 42000]]],
        ['name' => 'Nasi Campur Ayong', 'slug' => 'nasi-campur-ayong', 'products' => [['Nasi Campur', 40000], ['Nasi Ayam Panggang', 35000]]],
        ['name' => 'Pempek & Batagor Atom 99', 'slug' => 'pempek-batagor-atom-99', 'products' => [['Pempek Kapal Selam', 28000], ['Batagor', 22000]]],
        ['name' => 'Rayan Kebab', 'slug' => 'rayan-kebab', 'products' => [['Kebab Sapi', 35000], ['Kebab Keju', 40000], ['Ayam Kebuli', 45000], ['Kentang Goreng', 22000]]],
        ['name' => 'Sate Babi Bawah Ruko', 'slug' => 'sate-babi-bawah-ruko', 'products' => [['Sate Babi 10 Tusuk', 50000], ['Lontong', 8000]]],
        ['name' => 'Tahu Kriuk Boss', 'slug' => 'tahu-kriuk-boss', 'products' => [['Tahu Kriuk Original', 20000], ['Tahu Kriuk Pedas', 22000]]],
        ['name' => 'Zibo Shaokao', 'slug' => 'zibo-shaokao', 'products' => [['Sate Sapi Shaokao', 35000], ['Jamur Panggang', 20000]]],
        ['name' => 'Bar GMFS', 'slug' => 'bar-gmfs', 'revenue_share_applies' => false, 'products' => [['Es Teh Manis', 10000], ['Jus Jeruk', 18000], ['Air Mineral', 8000]]],
    ];

    public function run(): void
    {
        $tenants = collect($this->tenants)->map(function (array $tenantData): Tenant {
            $tenant = Tenant::query()->create([
                'name' => $tenantData['name'],
                'slug' => $tenantData['slug'],
                'is_active' => true,
                'revenue_share_applies' => $tenantData['revenue_share_applies'] ?? true,
            ]);

            $outlet = Outlet::query()->create([
                'tenant_id' => $tenant->id,
                'name' => $tenant->name.' - Outlet 1',
                'is_active' => true,
            ]);

            foreach ($tenantData['products'] as [$productName, $price]) {
                Product::query()->create([
                    'tenant_id' => $tenant->id,
                    'outlet_id' => $outlet->id,
                    'name' => $productName,
                    'price' => $price,
                    'is_active' => true,
                ]);
            }

            return $tenant;
        });

        User::query()->create([
            'name' => 'Pengelola GMFS',
            'email' => 'pengelola@example.com',
            'password' => 'password',
            'role' => 'operator',
            'api_token' => hash('sha256', 'operator-token'),
        ]);

        User::query()->create([
            'name' => 'Kasir GMFS',
            'email' => 'kasir@example.com',
            'password' => 'password',
            'role' => 'cashier',
        ]);

        foreach ($tenants as $tenant) {
            User::query()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Penjaga '.$tenant->name,
                'email' => $tenant->slug.'@example.com',
                'password' => 'password',
                'role' => 'tenant_manager',
                'api_token' => hash('sha256', $tenant->slug.'-token'),
            ]);
        }
    }
}
