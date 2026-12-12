<?php

use App\Http\Controllers\ActiveBranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PosReceiptController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('pos', 'pos')->middleware('branch.active')->name('pos');
    Route::get('pos/receipt/{uuid}', [PosReceiptController::class, 'show'])
        ->name('pos.receipt.show');
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::put('active-branch', [ActiveBranchController::class, 'update'])
        ->name('active-branch.update');

    // Adding and editing happen in a dialog on the list pages. These redirects
    // keep old bookmarks to the former form pages working.
    foreach (['categories', 'products'] as $resource) {
        Route::redirect("{$resource}/create", "/{$resource}");
        Route::redirect("{$resource}/{id}/edit", "/{$resource}");
    }

    Route::resource('categories', CategoryController::class)
        ->only(['index', 'store', 'update', 'destroy']);
    Route::resource('products', ProductController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
});

require __DIR__.'/settings.php';
