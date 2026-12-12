<?php

use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\PosCatalogController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1/pos')->middleware(['auth:sanctum', 'branch.active'])->group(function () {
    Route::get('catalog', PosCatalogController::class)->name('api.v1.pos.catalog');
    Route::post('sales', [CheckoutController::class, 'store'])->name('api.v1.pos.sales.store');
});
