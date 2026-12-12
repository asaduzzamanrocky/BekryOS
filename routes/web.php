<?php

use App\Http\Controllers\ActiveBranchController;
use App\Http\Controllers\CashShiftController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PosReceiptController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\AccountsController;
use App\Http\Controllers\DeliveriesController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

// Guests are sent on to the login page.
Route::redirect('/', '/dashboard')->name('home');
Route::put('language', LanguageController::class)->middleware('throttle:30,1')->name('language.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('pos', PosController::class)->middleware('branch.active')->name('pos');
    Route::get('pos/receipt/{uuid}', [PosReceiptController::class, 'show'])
        ->name('pos.receipt.show');
    // Sends cashiers on to the POS, the only place they work in.
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::put('active-branch', [ActiveBranchController::class, 'update'])
        ->name('active-branch.update');

    // Adding and editing happen in a dialog on the list pages. These redirects
    // keep old bookmarks to the former form pages working.
    foreach (['categories', 'products'] as $resource) {
        Route::redirect("{$resource}/create", "/{$resource}");
        Route::redirect("{$resource}/{id}/edit", "/{$resource}");
    }

    Route::middleware('can:manage-catalog')->group(function () {
        Route::resource('categories', CategoryController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::resource('products', ProductController::class)
            ->only(['index', 'store', 'update', 'destroy']);
    });

    Route::get('cash-shifts', [CashShiftController::class, 'index'])
        ->middleware('can:view-reports')
        ->name('cash-shifts.index');
    Route::prefix('cash-shifts/{shift}')->name('cash-shifts.')->whereNumber('shift')->group(function () {
        Route::get('/', [CashShiftController::class, 'show'])->can('view', 'shift')->name('show');
        Route::get('report', [CashShiftController::class, 'report'])->can('view', 'shift')->name('report');
        Route::post('close', [CashShiftController::class, 'close'])->can('close', 'shift')->name('close');
        Route::post('approve', [CashShiftController::class, 'approve'])->can('approve', 'shift')->name('approve');
    });

    Route::get('sales', [SaleController::class, 'index'])
        ->middleware('can:view-reports')
        ->name('sales.index');
    Route::middleware('can:view-reports')->group(function () {
        Route::get('accounts', [AccountsController::class, 'index'])->name('accounts.index');
        Route::post('accounts/expenses', [AccountsController::class, 'expense'])->name('accounts.expenses.store');
        Route::post('accounts/transfers', [AccountsController::class, 'transfer'])->name('accounts.transfers.store');
    });
    Route::middleware('can:view-reports')->group(function () {
        Route::get('deliveries', [DeliveriesController::class, 'index'])->name('deliveries.index');
        Route::patch('deliveries/{order}/status', [DeliveriesController::class, 'updateStatus'])->name('deliveries.status');
        Route::post('deliveries/{order}/settle-cod', [DeliveriesController::class, 'settleCod'])->name('deliveries.cod.settle');
    });
    Route::middleware('can:manage-catalog')->group(function () {
        Route::get('daily-stock', [StockController::class, 'daily'])->name('stock.daily');
        Route::post('daily-stock', [StockController::class, 'addDaily'])->name('stock.daily.store');
        Route::post('production-batches/{batch}/undo', [StockController::class, 'undoProduction'])->name('stock.production.undo');
        Route::get('expiry', [StockController::class, 'expiry'])->name('stock.expiry');
        Route::post('stock/wastage', [StockController::class, 'wastage'])->name('stock.wastage');
    });
});

require __DIR__.'/settings.php';
