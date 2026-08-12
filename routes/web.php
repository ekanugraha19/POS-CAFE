<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CafeOrderPageController;
use App\Http\Controllers\CafeOrderDashboardController;
use App\Http\Controllers\CategoryCustomRequestAdminController;
use App\Http\Controllers\FinanceReportController;
use App\Http\Controllers\KitchenDashboardController;
use App\Http\Controllers\MenuAdminController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TableQrController;
use App\Http\Controllers\UserAdminController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\CashierShiftController;
use App\Http\Controllers\PosReportController;
use App\Http\Controllers\PosTransactionController;
use App\Http\Controllers\Admin\CashierShiftReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('menu.index');
    }

    return auth()->user()->role === \App\Models\User::ROLE_DAPUR
        ? redirect()->route('kitchen.index')
        : redirect()->route('menu.index');
});

Route::get('/menu', [CafeOrderPageController::class, 'index'])->name('menu.index');
Route::get('/menu/table/{cafeTable:qr_token}', [CafeOrderPageController::class, 'table'])->name('menu.table');
Route::post('/menu/orders', [CafeOrderPageController::class, 'store'])->name('menu.orders.store');
Route::get('/orders', [CafeOrderDashboardController::class, 'index'])->name('orders.index');
Route::get('/orders/{order}', [CafeOrderDashboardController::class, 'show'])->name('orders.show');
Route::get('/orders/{order}/receipt', [CafeOrderDashboardController::class, 'receipt'])->name('orders.receipt');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::middleware('role:admin,kasir,dapur')->group(function (): void {
        Route::get('/transactions', [PosTransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/{transaction}', [PosTransactionController::class, 'show'])->name('transactions.show');
    });

    Route::middleware('role:admin,kasir')->group(function (): void {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos/open', [PosController::class, 'open'])->name('pos.open');
        Route::post('/pos/orders', [PosController::class, 'store'])->name('pos.store');
        Route::post('/pos/pay', [PosController::class, 'pay'])->name('pos.pay');
        Route::get('/pos/receipt/{transaction}', [PosController::class, 'receipt'])->name('pos.receipt');
        Route::post('/pos/transactions/{transaction}/void', [PosController::class, 'void'])->name('pos.void');
        Route::get('/pos/closing', [CashierShiftController::class, 'show'])->name('pos.closing');
        Route::post('/pos/closing', [CashierShiftController::class, 'close'])->name('pos.close');
        Route::get('/pos/reports', [PosReportController::class, 'index'])->name('pos.reports');
    });

    Route::get('/kitchen', [KitchenDashboardController::class, 'index'])
        ->middleware('role:admin,dapur')
        ->name('kitchen.index');

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/admin/users', [UserAdminController::class, 'index'])->name('admin.users.index');
        Route::post('/admin/users', [UserAdminController::class, 'store'])->name('admin.users.store');
        Route::patch('/admin/users/{user}', [UserAdminController::class, 'update'])->name('admin.users.update');
        Route::delete('/admin/users/{user}', [UserAdminController::class, 'destroy'])->name('admin.users.destroy');
        Route::get('/admin/menus', [MenuAdminController::class, 'index'])->name('admin.menus.index');
        Route::post('/admin/menus', [MenuAdminController::class, 'store'])->name('admin.menus.store');
        Route::patch('/admin/menus/{menu}', [MenuAdminController::class, 'update'])->name('admin.menus.update');
        Route::delete('/admin/menus/{menu}', [MenuAdminController::class, 'destroy'])->name('admin.menus.destroy');
        Route::get('/admin/finance', [FinanceReportController::class, 'index'])->name('admin.finance.index');
        Route::get('/admin/finance/export', [FinanceReportController::class, 'export'])->name('admin.finance.export');
        Route::get('/admin/pos-shifts', [CashierShiftReportController::class, 'index'])->name('admin.pos-shifts.index');
        Route::get('/admin/pos-shifts/export', [CashierShiftReportController::class, 'export'])->name('admin.pos-shifts.export');
        Route::get('/admin/pos-shifts/{shift}', [CashierShiftReportController::class, 'show'])->name('admin.pos-shifts.show');
        Route::get('/admin/table-qr', [TableQrController::class, 'index'])->name('admin.table-qr.index');
        Route::post('/admin/table-qr', [TableQrController::class, 'store'])->name('admin.table-qr.store');
        Route::patch('/admin/table-qr/{cafeTable}', [TableQrController::class, 'update'])->name('admin.table-qr.update');
        Route::delete('/admin/table-qr/{cafeTable}', [TableQrController::class, 'destroy'])->name('admin.table-qr.destroy');
        Route::post('/admin/custom-requests', [CategoryCustomRequestAdminController::class, 'store'])->name('admin.custom-requests.store');
        Route::delete('/admin/custom-requests/{customRequest}', [CategoryCustomRequestAdminController::class, 'destroy'])->name('admin.custom-requests.destroy');
    });

    Route::patch('/orders/{order}/status', [CafeOrderDashboardController::class, 'updateStatus'])
        ->middleware('role:admin,dapur')
        ->name('orders.update-status');
    Route::patch('/kitchen/pos-items/{item}', [KitchenDashboardController::class, 'updatePosItem'])->middleware('role:admin,dapur')->name('kitchen.pos-items.update');
});
