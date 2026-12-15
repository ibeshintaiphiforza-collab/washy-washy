<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ServiceCategoryController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {

    // ------------------------------------------------------------- Dashboard
    Route::get('/dashboard', DashboardController::class)
        ->middleware('can:dashboard.view')
        ->name('dashboard');

    // ------------------------------------------------------------ Kasir / POS
    Route::middleware('can:pos.access')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
        Route::get('/pos/cari-pelanggan', [PosController::class, 'cariPelanggan'])->name('pos.cari-pelanggan');
        Route::post('/pos/pelanggan', [PosController::class, 'simpanPelanggan'])->name('pos.pelanggan.store');
    });

    // ---------------------------------------------------------------- Order
    Route::middleware('can:orders.view')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/nota', [OrderController::class, 'nota'])->name('orders.nota');
        Route::get('/orders/{order}/cetak', [OrderController::class, 'cetak'])->name('orders.cetak');
    });

    Route::middleware('can:orders.update')->group(function () {
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    });

    Route::middleware('can:orders.change_status')->group(function () {
        Route::post('/orders/{order}/status', [OrderController::class, 'ubahStatus'])->name('orders.status');
    });

    Route::middleware('can:payments.process')->group(function () {
        Route::post('/orders/{order}/pembayaran', [OrderController::class, 'simpanPembayaran'])->name('orders.pembayaran');
    });

    Route::middleware('can:orders.delete')->group(function () {
        Route::post('/orders/{order}/batalkan', [OrderController::class, 'batalkan'])->name('orders.batalkan');
    });

    // -------------------------------------------------------- Papan Produksi
    Route::middleware('can:production.view')->group(function () {
        Route::get('/produksi', [ProductionController::class, 'index'])->name('production.index');
        // Endpoint JSON untuk auto-refresh papan tiap 30 detik.
        Route::get('/produksi/data', [ProductionController::class, 'data'])->name('production.data');
    });

    // ------------------------------------------------------------ Pelanggan
    Route::middleware('can:customers.view')->group(function () {
        Route::get('/pelanggan', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/pelanggan/export', [CustomerController::class, 'export'])->name('customers.export');
        Route::get('/pelanggan/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    });

    Route::middleware('can:customers.manage')->group(function () {
        Route::get('/pelanggan-baru', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/pelanggan', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/pelanggan/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/pelanggan/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/pelanggan/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
        Route::post('/pelanggan/{customer}/poin', [CustomerController::class, 'tambahPoin'])->name('customers.poin');
    });

    // ------------------------------------------------------------- Layanan
    Route::middleware('can:services.view')->group(function () {
        Route::get('/layanan', [ServiceController::class, 'index'])->name('services.index');
        Route::get('/kategori', [ServiceCategoryController::class, 'index'])->name('service-categories.index');
    });

    Route::middleware('can:services.manage')->group(function () {
        Route::get('/layanan/baru', [ServiceController::class, 'create'])->name('services.create');
        Route::post('/layanan', [ServiceController::class, 'store'])->name('services.store');
        Route::get('/layanan/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
        Route::put('/layanan/{service}', [ServiceController::class, 'update'])->name('services.update');
        Route::delete('/layanan/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');
        Route::patch('/layanan/{service}/toggle', [ServiceController::class, 'toggleAktif'])->name('services.toggle');

        Route::post('/kategori', [ServiceCategoryController::class, 'store'])->name('service-categories.store');
        Route::put('/kategori/{serviceCategory}', [ServiceCategoryController::class, 'update'])->name('service-categories.update');
        Route::delete('/kategori/{serviceCategory}', [ServiceCategoryController::class, 'destroy'])->name('service-categories.destroy');
        Route::post('/kategori/{serviceCategory}/urut', [ServiceCategoryController::class, 'geserUrutan'])->name('service-categories.urut');
    });

    // ------------------------------------------------------------- Laporan
    Route::middleware('can:reports.view')->group(function () {
        Route::get('/laporan/penjualan', [ReportController::class, 'penjualan'])->name('reports.sales');
        Route::get('/laporan/layanan-terlaris', [ReportController::class, 'layananTerlaris'])->name('reports.services');
        Route::get('/laporan/kasir', [ReportController::class, 'perKasir'])->name('reports.cashiers');
        Route::get('/laporan/laba-rugi', [ReportController::class, 'labaRugi'])->name('reports.profit');
        Route::get('/laporan/status-order', [ReportController::class, 'statusOrder'])->name('reports.status');
    });

    Route::middleware('can:reports.export')->group(function () {
        Route::get('/laporan/penjualan/export', [ReportController::class, 'exportPenjualan'])->name('reports.sales.export');
        Route::get('/laporan/layanan-terlaris/export', [ReportController::class, 'exportLayanan'])->name('reports.services.export');
        Route::get('/laporan/kasir/export', [ReportController::class, 'exportKasir'])->name('reports.cashiers.export');
        Route::get('/laporan/laba-rugi/export', [ReportController::class, 'exportLabaRugi'])->name('reports.profit.export');
        Route::get('/laporan/status-order/export', [ReportController::class, 'exportStatus'])->name('reports.status.export');
    });

    // --------------------------------------------------------- Pengeluaran
    Route::middleware('can:expenses.manage')->group(function () {
        Route::get('/pengeluaran', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/pengeluaran', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::put('/pengeluaran/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/pengeluaran/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    });

    // -------------------------------------------------------------- Pengguna
    Route::middleware('can:users.manage')->group(function () {
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::get('/pengguna/baru', [UserController::class, 'create'])->name('users.create');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('/pengguna/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::patch('/pengguna/{user}/toggle', [UserController::class, 'toggleAktif'])->name('users.toggle');
    });

    // --------------------------------------------------- Role & Permission
    Route::middleware('can:roles.manage')->group(function () {
        Route::get('/role', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/role/baru', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/role', [RoleController::class, 'store'])->name('roles.store');
        Route::get('/role/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/role/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/role/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });

    // ------------------------------------------------------------- Outlet
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/pengaturan/outlet', [SettingController::class, 'outlet'])->name('settings.outlet');
        Route::put('/pengaturan/outlet', [SettingController::class, 'perbaruiOutlet'])->name('settings.outlet.update');
        Route::put('/pengaturan/nota', [SettingController::class, 'perbaruiNota'])->name('settings.nota.update');
        Route::put('/pengaturan/transaksi', [SettingController::class, 'perbaruiTransaksi'])->name('settings.transaksi.update');
        Route::put('/pengaturan/loyalitas', [SettingController::class, 'perbaruiLoyalitas'])->name('settings.loyalitas.update');
        Route::delete('/pengaturan/outlet/logo', [SettingController::class, 'hapusLogo'])->name('settings.outlet.logo.destroy');
    });

    // -------------------------------------------------------- Log Aktivitas
    Route::get('/log-aktivitas', [ActivityLogController::class, 'index'])
        ->middleware('can:activity_logs.view')
        ->name('activity-logs.index');

    // --------------------------------------------------------------- Profil
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/ganti-password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/ganti-password', [PasswordController::class, 'update'])->name('password.ubah');
});

require __DIR__.'/auth.php';
