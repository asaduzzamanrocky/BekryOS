<?php

use App\Models\AccountingTransaction;
use App\Models\Branch;
use App\Models\DeliveryOrder;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

it('refuses to seed a non-empty database without force', function () {
    Tenant::create([
        'name' => 'Existing bakery',
        'currency_code' => 'BDT',
        'timezone' => 'Asia/Dhaka',
    ]);

    expect(Artisan::call('bakeryos:demo-seed'))->toBe(1)
        ->and(Artisan::output())->toContain('Database already contains data');

    expect(User::query()->count())->toBe(0);
});

it('allows a forced demo seed without deleting existing bakery data', function () {
    $existing = Tenant::create([
        'name' => 'Existing bakery',
        'currency_code' => 'BDT',
        'timezone' => 'Asia/Dhaka',
    ]);

    expect(Artisan::call('bakeryos:demo-seed', ['--force' => true]))->toBe(0)
        ->and(Tenant::query()->whereKey($existing->id)->exists())->toBeTrue()
        ->and(Tenant::query()->where('name', 'Sweet Crumbs Bakery')->exists())->toBeTrue();
});

it('seeds the demo bakery, sample records, and one-time strong passwords', function () {
    expect(Artisan::call('bakeryos:demo-seed'))->toBe(0);
    $output = Artisan::output();

    $tenant = Tenant::query()->where('name', 'Sweet Crumbs Bakery')->firstOrFail();
    app(TenantContext::class)->set($tenant);
    $users = User::query()->whereIn('email', [
        'owner@bakeryos.test',
        'manager1@bakeryos.test',
        'cashier1@bakeryos.test',
        'manager2@bakeryos.test',
        'cashier2@bakeryos.test',
    ])->get();

    expect(Branch::query()->where('tenant_id', $tenant->id)->count())->toBe(2)
        ->and(Product::query()->where('tenant_id', $tenant->id)->count())->toBe(20)
        ->and(Sale::query()->where('tenant_id', $tenant->id)->count())->toBe(8)
        ->and(DeliveryOrder::query()->where('tenant_id', $tenant->id)->count())->toBe(2)
        ->and(ProductionBatch::query()->where('tenant_id', $tenant->id)->count())->toBe(40)
        ->and(AccountingTransaction::query()->where('tenant_id', $tenant->id)->count())->toBe(2)
        ->and($users)->toHaveCount(5)
        ->and($output)->toContain('Temporary passwords are shown once');

    foreach ($users as $user) {
        expect($user->password)->not->toBe('password');
        expect($user->email_verified_at)->not->toBeNull();
    }

    foreach ($users as $user) {
        preg_match('/'.preg_quote($user->email, '/').'\s*\|\s*([A-Za-z0-9]{32})/', $output, $matches);
        expect($matches)->not->toBeEmpty();
        $password = $matches[1];
        expect(strlen($password))->toBeGreaterThanOrEqual(32)
            ->and(substr_count($output, $password))->toBe(1)
            ->and(Hash::check($password, $user->password))->toBeTrue();
    }

    expect(ProductionBatch::query()->where('tenant_id', $tenant->id)->whereDate('expires_at', today())->exists())->toBeTrue()
        ->and(ProductionBatch::query()->where('tenant_id', $tenant->id)->whereDate('expires_at', today()->addDay())->exists())->toBeTrue();
});
