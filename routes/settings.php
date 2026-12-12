<?php

use App\Http\Controllers\Settings\ApprovalPinController;
use App\Http\Controllers\Settings\BranchController;
use App\Http\Controllers\Settings\BusinessSettingsController;
use App\Http\Controllers\Settings\CashRegisterController;
use App\Http\Controllers\Settings\DeliveryController;
use App\Http\Controllers\Settings\PreferenceController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SettingsController;
use App\Http\Controllers\Settings\SmsController;
use App\Http\Controllers\Settings\StaffController;
use App\Models\Branch;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.context'])->group(function () {
    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified', 'tenant.context'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::redirect('settings/appearance', '/settings?tab=preferences');

    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::patch('settings/preferences', [PreferenceController::class, 'update'])->name('settings.preferences.update');

    Route::put('settings/approval-pin', [ApprovalPinController::class, 'update'])
        ->middleware(['can:manage-branches', 'throttle:6,1'])->name('settings.approval-pin.update');

    Route::middleware('can:manage-business')->name('settings.')->group(function () {
        Route::put('settings/business', [BusinessSettingsController::class, 'update'])->name('business.update');
        Route::post('settings/logo', [BusinessSettingsController::class, 'storeLogo'])->name('logo.store');
        Route::delete('settings/logo', [BusinessSettingsController::class, 'destroyLogo'])->name('logo.destroy');
        Route::put('settings/tax', [BusinessSettingsController::class, 'updateTax'])->name('tax.update');
        Route::put('settings/sms', [SmsController::class, 'update'])->name('sms.update');
        Route::put('settings/sms/templates/{template}', [SmsController::class, 'updateTemplate'])->name('sms.template');
        Route::post('settings/sms/test', [SmsController::class, 'test'])->middleware('throttle:5,1')->name('sms.test');
        Route::post('settings/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::put('settings/staff/{member}', [StaffController::class, 'update'])->whereNumber('member')->name('staff.update');
        Route::delete('settings/staff/{member}', [StaffController::class, 'destroy'])->whereNumber('member')->name('staff.destroy');
    });

    Route::post('settings/branches', [BranchController::class, 'store'])
        ->can('create', Branch::class)->name('settings.branches.store');
    Route::middleware('can:update,branch')->name('settings.')->group(function () {
        Route::put('settings/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::put('settings/branches/{branch}/receipt', [BranchController::class, 'updateReceipt'])->name('receipt.update');
        Route::put('settings/branches/{branch}/payments', [BranchController::class, 'updatePayments'])->name('payments.update');
        Route::put('settings/branches/{branch}/cash-limit', [CashRegisterController::class, 'updateLimit'])->name('cash-limit.update');
        Route::post('settings/branches/{branch}/registers', [CashRegisterController::class, 'store'])->name('registers.store');
        Route::put('settings/branches/{branch}/registers/{register}', [CashRegisterController::class, 'update'])->whereNumber('register')->name('registers.update');
        Route::put('settings/branches/{branch}/delivery-partners/{driver}', [DeliveryController::class, 'updatePartner'])->name('delivery-partners.update');
        Route::delete('settings/branches/{branch}/delivery-partners/{driver}', [DeliveryController::class, 'destroyPartner'])->name('delivery-partners.destroy');
        Route::post('settings/branches/{branch}/delivery-zones', [DeliveryController::class, 'storeZone'])->name('delivery-zones.store');
        Route::put('settings/branches/{branch}/delivery-zones/{zone}', [DeliveryController::class, 'updateZone'])->whereNumber('zone')->name('delivery-zones.update');
        Route::delete('settings/branches/{branch}/delivery-zones/{zone}', [DeliveryController::class, 'destroyZone'])->whereNumber('zone')->name('delivery-zones.destroy');
    });
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
