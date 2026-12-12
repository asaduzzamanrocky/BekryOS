<?php

use App\Http\Controllers\AccountsController;
use App\Http\Controllers\ActiveBranchController;
use App\Http\Controllers\CashShiftController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveriesController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\PaymentMethodsController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PosReceiptController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

// Guests are sent on to the login page.
Route::get('/', [HomeController::class, 'index'])->name('home');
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
        Route::get('accounts/list', [AccountsController::class, 'accountList'])->name('accounts.list');
        Route::post('accounts/list', [AccountsController::class, 'createAccount'])->name('accounts.list.store');
        Route::put('accounts/list/{account}', [AccountsController::class, 'updateAccount'])->name('accounts.list.update');
        Route::post('accounts/list/{account}/deactivate', [AccountsController::class, 'deactivateAccount'])->name('accounts.list.deactivate');
        Route::get('accounts/expenses', [AccountsController::class, 'expenses'])->name('accounts.expenses');
        Route::get('accounts/income', [AccountsController::class, 'income'])->name('accounts.income');
        Route::get('accounts/transfers', [AccountsController::class, 'transfers'])->name('accounts.transfers');
        Route::post('accounts/{kind}', [AccountsController::class, 'createTransaction'])
            ->whereIn('kind', ['expense', 'income', 'transfer'])
            ->name('accounts.transactions.store');
        Route::post('accounts/transactions/{transaction}/reverse', [AccountsController::class, 'reverseTransaction'])
            ->name('accounts.transactions.reverse');
        Route::get('accounts/day-book', [AccountsController::class, 'dayBook'])->name('accounts.day-book');
        Route::get('accounts/books', [AccountsController::class, 'books'])->name('accounts.books');
        Route::get('accounts/reports', [AccountsController::class, 'reports'])->name('accounts.reports');
        Route::get('accounts/reports/export', [AccountsController::class, 'exportReports'])->name('accounts.reports.export');
        Route::get('payment-methods', [PaymentMethodsController::class, 'index'])->name('payment-methods.index');
        Route::post('payment-methods', [PaymentMethodsController::class, 'store'])->name('payment-methods.store');
        Route::put('payment-methods/{method}', [PaymentMethodsController::class, 'update'])->name('payment-methods.update');
        Route::post('payment-methods/reorder', [PaymentMethodsController::class, 'reorder'])->name('payment-methods.reorder');
    });
    Route::middleware('can:view-reports')->group(function () {
        Route::get('deliveries', [DeliveriesController::class, 'index'])->name('deliveries.index');
        Route::get('riders', [DeliveriesController::class, 'riders'])->name('deliveries.riders');
        Route::post('riders', [DeliveriesController::class, 'storeRider'])->name('deliveries.riders.store');
        Route::get('delivery-zones', [DeliveriesController::class, 'zones'])->name('deliveries.zones');
        Route::post('delivery-zones', [DeliveriesController::class, 'storeZone'])->name('deliveries.zones.store');
        Route::post('delivery-time-slots', [DeliveriesController::class, 'storeSlot'])->name('deliveries.slots.store');
        Route::patch('deliveries/{order}/assignment', [DeliveriesController::class, 'assign'])->name('deliveries.assignment');
        Route::patch('deliveries/{order}/status', [DeliveriesController::class, 'updateStatus'])->name('deliveries.status');
        Route::post('deliveries/{order}/settle-cod', [DeliveriesController::class, 'settleCod'])->name('deliveries.cod.settle');
    });
    Route::middleware('can:manage-catalog')->group(function () {
        Route::get('daily-stock', [StockController::class, 'daily'])->name('stock.daily');
        Route::post('daily-stock', [StockController::class, 'addDaily'])->name('stock.daily.store');
        Route::get('production-batches', [StockController::class, 'batches'])->name('stock.batches');
        Route::get('stock-ledger', [StockController::class, 'ledger'])->name('stock.ledger');
        Route::get('wastage', [StockController::class, 'wastageList'])->name('stock.wastage.list');
        Route::post('production-batches/{batch}/undo', [StockController::class, 'undoProduction'])->name('stock.production.undo');
        Route::get('expiry', [StockController::class, 'expiry'])->name('stock.expiry');
        Route::post('stock/wastage', [StockController::class, 'wastage'])->name('stock.wastage');
    });
});

require __DIR__.'/settings.php';
