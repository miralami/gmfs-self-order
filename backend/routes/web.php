<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CashierController;
use App\Http\Controllers\Web\CustomerController;
use App\Http\Controllers\Web\Gerai\AddonController;
use App\Http\Controllers\Web\Gerai\IngredientController;
use App\Http\Controllers\Web\Gerai\MenuController;
use App\Http\Controllers\Web\Pengelola\AccountController;
use App\Http\Controllers\Web\Pengelola\CategoryController;
use App\Http\Controllers\Web\Pengelola\DashboardController;
use App\Http\Controllers\Web\Pengelola\MenuOverviewController;
use App\Http\Controllers\Web\Pengelola\OrderHistoryController;
use App\Http\Controllers\Web\Pengelola\RevenueShareController;
use App\Http\Controllers\Web\Pengelola\TenantController;
use App\Http\Controllers\Web\TenantDashboardController;
use Illuminate\Support\Facades\Route;

// Pelanggan: no login. The QR code on each table opens /meja/{nomor}.
Route::controller(CustomerController::class)->group(function () {
    Route::get('/', 'home')->name('beranda');
    Route::post('/meja', 'chooseTable')->name('meja.pilih');
    Route::post('/selesai', 'finish')->name('selesai'); // Fitur tambahan DM-21
    Route::get('/meja/{number}', 'table')->whereNumber('number')->name('meja');
    Route::get('/menu', 'menu')->name('menu');
    Route::get('/menu/{product}', 'product')->whereNumber('product')->name('menu.produk');
    Route::get('/menu/{product}/foto', 'photo')->whereNumber('product')->name('menu.foto'); // Fitur tambahan DM-18
    Route::post('/keranjang', 'addToCart')->name('keranjang.tambah');
    Route::post('/keranjang/ubah', 'updateCart')->name('keranjang.ubah');
    Route::post('/keranjang/kosongkan', 'clearCart')->name('keranjang.kosongkan');
    Route::get('/pesanan/baru', 'review')->name('pesanan.baru');
    Route::post('/pesanan', 'place')->name('pesanan.buat');
    Route::get('/pesanan/{reference}', 'show')->name('pesanan.show');
    Route::post('/pesanan/{reference}/qr-baru', 'newQr')->name('pesanan.qr-baru');
    Route::post('/pesanan/{reference}/tunai', 'payByCash')->name('pesanan.tunai'); // Fitur tambahan DM-24
    Route::post('/pesanan/{reference}/cek-status', 'checkStatus')->name('pesanan.cek-status');
});

// Acuan design system, hanya di komputer pengembangan (docs/DESAIN-ANTARMUKA.md).
if (app()->environment('local', 'testing')) {
    Route::view('/design-system', 'design-system')->name('design-system');
}

// Staf: kasir, gerai, pengelola.
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'create'])->name('masuk');
    Route::post('/masuk', [AuthController::class, 'store'])->middleware('throttle:10,1');
});

// no-store: after logging out, the Back button must not show the page again.
Route::middleware(['auth', 'cache.headers:no_store'])->group(function () {
    Route::post('/keluar', [AuthController::class, 'destroy'])->name('keluar');

    Route::middleware('peran:cashier')->group(function () {
        Route::get('/kasir', [CashierController::class, 'index'])->name('kasir.index');
        Route::post('/kasir/{reference}/konfirmasi', [CashierController::class, 'confirm'])->name('kasir.konfirmasi');
    });

    Route::middleware('peran:tenant_manager')->group(function () {
        Route::get('/gerai', [TenantDashboardController::class, 'index'])->name('gerai.index');
        Route::post('/gerai/pesanan/{tenantOrder}/proses', [TenantDashboardController::class, 'queue'])
            ->whereNumber('tenantOrder')
            ->name('gerai.proses');
        Route::get('/gerai/pendapatan', [TenantDashboardController::class, 'revenue'])->name('gerai.pendapatan');
        Route::get('/gerai/pendapatan/ekspor', [TenantDashboardController::class, 'exportRevenue'])->name('gerai.pendapatan.ekspor'); // DM-23

        // Fitur tambahan DM-15 (kelola menu) dan DM-18 (foto): tidak ada di naskah Bab I sampai III.
        Route::prefix('/gerai/menu')->name('gerai.menu.')->controller(MenuController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/baru', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{product}/ubah', 'edit')->whereNumber('product')->name('edit');
            Route::put('/{product}', 'update')->whereNumber('product')->name('update');
            Route::post('/{product}/ketersediaan', 'toggleAvailability')->whereNumber('product')->name('ketersediaan');
            Route::post('/{product}/arsip', 'toggleArchive')->whereNumber('product')->name('arsip');
        });

        // Fitur tambahan DM-16 (add-on, resep, dan stok bahan).
        Route::prefix('/gerai/addon')->name('gerai.addon.')->controller(AddonController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{addon}', 'update')->whereNumber('addon')->name('update');
            Route::post('/{addon}/ketersediaan', 'toggleAvailability')->whereNumber('addon')->name('ketersediaan');
            Route::post('/{addon}/arsip', 'toggleArchive')->whereNumber('addon')->name('arsip');
        });

        Route::prefix('/gerai/bahan')->name('gerai.bahan.')->controller(IngredientController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{ingredient}', 'update')->whereNumber('ingredient')->name('update');
            Route::post('/{ingredient}/stok', 'adjust')->whereNumber('ingredient')->name('stok');
            Route::post('/{ingredient}/arsip', 'toggleArchive')->whereNumber('ingredient')->name('arsip');
            Route::get('/{ingredient}/riwayat', 'history')->whereNumber('ingredient')->name('riwayat');
        });
    });

    Route::middleware('peran:operator')->group(function () {
        Route::prefix('/pengelola')->name('pengelola.')->group(function () {
            Route::get('/', [DashboardController::class, 'index'])->name('index');
            Route::get('/bagi-hasil', [RevenueShareController::class, 'index'])->name('bagi-hasil');
            // Fitur tambahan DM-19 (unduh rekap) dan DM-17 (riwayat, menu, gerai, akun, kategori).
            Route::get('/bagi-hasil/ekspor', [RevenueShareController::class, 'export'])->name('bagi-hasil.ekspor');
            // Fitur tambahan DM-23: rincian per pesanan untuk satu gerai.
            Route::get('/bagi-hasil/{tenant}', [RevenueShareController::class, 'tenant'])->whereNumber('tenant')->name('bagi-hasil.gerai');
            Route::get('/bagi-hasil/{tenant}/ekspor', [RevenueShareController::class, 'exportTenant'])->whereNumber('tenant')->name('bagi-hasil.gerai.ekspor');
            Route::get('/pesanan', [OrderHistoryController::class, 'index'])->name('pesanan');
            Route::get('/pesanan/ekspor', [OrderHistoryController::class, 'export'])->name('pesanan.ekspor');
            Route::get('/pesanan/{checkout}', [OrderHistoryController::class, 'show'])->whereNumber('checkout')->name('pesanan.rincian'); // DM-23
            Route::get('/menu', [MenuOverviewController::class, 'index'])->name('menu');

            Route::get('/gerai', [TenantController::class, 'index'])->name('gerai.index');
            Route::post('/gerai', [TenantController::class, 'store'])->name('gerai.store');
            Route::put('/gerai/{tenant}', [TenantController::class, 'update'])->whereNumber('tenant')->name('gerai.update');
            Route::post('/gerai/{tenant}/akun', [TenantController::class, 'storeAccount'])->whereNumber('tenant')->name('gerai.akun');

            Route::get('/akun', [AccountController::class, 'index'])->name('akun.index');
            Route::post('/akun', [AccountController::class, 'store'])->name('akun.store');
            Route::post('/akun/{user}/sandi', [AccountController::class, 'resetPassword'])->whereNumber('user')->name('akun.sandi');
            Route::post('/akun/{user}/aktif', [AccountController::class, 'toggleActive'])->whereNumber('user')->name('akun.aktif');

            Route::get('/kategori', [CategoryController::class, 'index'])->name('kategori.index');
            Route::post('/kategori', [CategoryController::class, 'store'])->name('kategori.store');
            Route::put('/kategori/{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('kategori.update');
            Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->whereNumber('category')->name('kategori.destroy');
        });
    });
});
