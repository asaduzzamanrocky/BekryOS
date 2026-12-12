<?php

use App\Models\AccountingAccount;
use App\Models\PaymentMethod;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('allows Owners to manage a branch payment method with uploads, status, and order', function () {
    Storage::fake('public');
    $branch = demoBranch('BR01');
    $wallet = AccountingAccount::where('branch_id', $branch->id)->where('code', '1020')->firstOrFail();
    $this->actingAs(demoUser('owner'))
        ->post('/payment-methods', [
            'code' => 'shop_wallet',
            'name_en' => 'Shop wallet',
            'name_bn' => 'দোকানের ওয়ালেট',
            'type' => 'mobile_wallet',
            'wallet_number' => '01712345678',
            'account_kind' => 'merchant',
            'fee_percent' => '1.50',
            'customer_pays_fee' => true,
            'requires_trx_id' => true,
            'accounting_account_id' => $wallet->id,
            'branch_id' => $branch->id,
            'icon' => UploadedFile::fake()->image('wallet.png'),
            'qr' => UploadedFile::fake()->image('qr.png'),
        ])->assertSessionHasNoErrors();

    $method = PaymentMethod::where('tenant_id', $branch->tenant_id)->where('code', 'shop_wallet')->firstOrFail();
    expect((bool) $method->branches()->whereKey($branch->id)->first()?->pivot->is_active)->toBeTrue();
    Storage::disk('public')->assertExists($method->icon_path);
    Storage::disk('public')->assertExists($method->qr_path);

    $this->put("/payment-methods/{$method->id}", [
        'name_en' => 'Shop wallet',
        'name_bn' => 'দোকানের ওয়ালেট',
        'type' => 'mobile_wallet',
        'wallet_number' => '01712345678',
        'wallet_number_override' => '01711111111',
        'account_kind' => 'merchant',
        'fee_percent' => '1.50',
        'customer_pays_fee' => true,
        'requires_trx_id' => true,
        'accounting_account_id' => $wallet->id,
        'branch_id' => $branch->id,
        'is_active' => false,
    ])->assertSessionHasNoErrors();
    expect((bool) $method->fresh()->branches()->whereKey($branch->id)->first()?->pivot->is_active)->toBeFalse()
        ->and($method->fresh()->branches()->whereKey($branch->id)->first()?->pivot->wallet_number_override)->toBe('01711111111');

    $orderedIds = PaymentMethod::where('tenant_id', $branch->tenant_id)->orderByDesc('sort_order')->limit(2)->pluck('id')->all();
    $this->post('/payment-methods/reorder', ['ids' => $orderedIds, 'start_index' => 0])->assertSessionHasNoErrors();
    expect(PaymentMethod::findOrFail($orderedIds[0])->sort_order)->toBe(0);
});

it('denies Cashiers access to payment-method administration', function () {
    $this->actingAs(demoUser('cashier1'))->get('/payment-methods')->assertForbidden();
});
