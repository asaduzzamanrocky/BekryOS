<?php

use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\PosCatalogController;
use App\Http\Controllers\Api\V1\PosShiftController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1/pos')->middleware(['auth:sanctum', 'branch.active'])->group(function () {
    Route::get('catalog', PosCatalogController::class)->name('api.v1.pos.catalog');
    Route::post('sales', [CheckoutController::class, 'store'])->name('api.v1.pos.sales.store');
    // Closing uses cash-shifts/{shift}/close, the same as from the office.
    Route::get('shift', [PosShiftController::class, 'show'])->name('api.v1.pos.shift.show');
    Route::post('shift', [PosShiftController::class, 'open'])->name('api.v1.pos.shift.open');
    Route::post('shift/movements', [PosShiftController::class, 'move'])->name('api.v1.pos.shift.move');
});
