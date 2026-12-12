<?php

use App\Http\Controllers\ActiveBranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('pos', 'pos')->name('pos');
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::put('active-branch', [ActiveBranchController::class, 'update'])
        ->name('active-branch.update');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('products', ProductController::class)->except('show');
});

require __DIR__.'/settings.php';
