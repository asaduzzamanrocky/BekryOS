<?php

use App\Http\Controllers\ActiveBranchController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::put('active-branch', [ActiveBranchController::class, 'update'])
        ->name('active-branch.update');
});

require __DIR__.'/settings.php';
