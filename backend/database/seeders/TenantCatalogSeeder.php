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
 * GMFS has 13 gerai plus a drinks bar run by the manager. The gerai names and
 * menus below are PLACEHOLDERS in the shape of the real stalls; replace them
 * with the menu boards photographed during the field observation (PLAN P0-02).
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
        ['name' => 'Mie Kuah Nusantara', 'slug' => 'mie-kuah-nusantara', 'products' => [['Mie Ayam Kuah', 28000], ['Mie Ayam Pangsit', 32000], ['Pangsit Rebus', 22000]]],
        ['name' => 'Burger Bakar', 'slug' => 'burger-bakar', 'products' => [['Burger Sapi', 45000], ['Burger Keju', 50000], ['Kentang Goreng', 22000]]],
        ['name' => 'Mangkok Sehat', 'slug' => 'mangkok-sehat', 'products' => [['Salad Ayam', 38000], ['Mangkuk Buah', 30000], ['Air Buah Segar', 15000]]],
        ['name' => 'Nasi Goreng Sudut', 'slug' => 'nasi-goreng-sudut', 'products' => [['Nasi Goreng Spesial', 35000], ['Nasi Goreng Seafood', 42000]]],
        ['name' => 'Mie Bangka Asli', 'slug' => 'mie-bangka-asli', 'products' => [['Mie Bangka Original', 33000], ['Mie Bangka Bakso', 38000]]],
        ['name' => 'Ayam Geprek Juara', 'slug' => 'ayam-geprek-juara', 'products' => [['Ayam Geprek', 27000], ['Ayam Geprek Keju', 32000]]],
        ['name' => 'Sate Madura', 'slug' => 'sate-madura', 'products' => [['Sate Ayam 10 Tusuk', 35000], ['Sate Kambing 10 Tusuk', 55000]]],
        ['name' => 'Bakso Urat', 'slug' => 'bakso-urat', 'products' => [['Bakso Urat', 28000], ['Bakso Telur', 30000]]],
        ['name' => 'Soto Betawi', 'slug' => 'soto-betawi', 'products' => [['Soto Betawi', 40000], ['Soto Ayam', 30000]]],
        ['name' => 'Dimsum Kukus', 'slug' => 'dimsum-kukus', 'products' => [['Siomay Ayam', 25000], ['Hakau Udang', 30000]]],
        ['name' => 'Es Teler Segar', 'slug' => 'es-teler-segar', 'products' => [['Es Teler', 22000], ['Es Campur', 20000]]],
        ['name' => 'Kopi Tubruk', 'slug' => 'kopi-tubruk', 'products' => [['Kopi Susu Gula Aren', 22000], ['Kopi Hitam', 15000]]],
        ['name' => 'Martabak Manis', 'slug' => 'martabak-manis', 'products' => [['Martabak Cokelat', 40000], ['Martabak Keju', 45000]]],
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
