<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CashierController;
use App\Http\Controllers\Web\CustomerController;
use App\Http\Controllers\Web\ManagerDashboardController;
use App\Http\Controllers\Web\TenantDashboardController;
use Illuminate\Support\Facades\Route;

// Pelanggan: no login. The QR code on each table opens /meja/{nomor}.
Route::controller(CustomerController::class)->group(function () {
    Route::get('/', 'home')->name('beranda');
    Route::post('/meja', 'chooseTable')->name('meja.pilih');
    Route::get('/meja/{number}', 'table')->whereNumber('number')->name('meja');
    Route::get('/menu', 'menu')->name('menu');
    Route::get('/menu/{product}', 'product')->whereNumber('product')->name('menu.produk');
    Route::post('/keranjang', 'addToCart')->name('keranjang.tambah');
    Route::post('/keranjang/ubah', 'updateCart')->name('keranjang.ubah');
    Route::post('/keranjang/kosongkan', 'clearCart')->name('keranjang.kosongkan');
    Route::get('/pesanan/baru', 'review')->name('pesanan.baru');
    Route::post('/pesanan', 'place')->name('pesanan.buat');
    Route::get('/pesanan/{reference}', 'show')->name('pesanan.show');
    Route::post('/pesanan/{reference}/qr-baru', 'newQr')->name('pesanan.qr-baru');
    Route::post('/pesanan/{reference}/cek-status', 'checkStatus')->name('pesanan.cek-status');
});

// Staf: kasir, gerai, pengelola.
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'create'])->name('masuk');
    Route::post('/masuk', [AuthController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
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
    });

    Route::middleware('peran:operator')->group(function () {
        Route::get('/pengelola', [ManagerDashboardController::class, 'index'])->name('pengelola.index');
    });
});
