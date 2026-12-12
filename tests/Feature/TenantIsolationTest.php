<?php

use App\Models\Branch;
use App\Models\DeviceSequence;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('throws when tenant-owned records are queried without tenant context', function () {
    app(TenantContext::class)->clear();

    expect(fn () => DeviceSequence::query()->count())
        ->toThrow(LogicException::class, 'Tenant context is required');
});

it('limits tenant-owned records to the current tenant and rejects cross-tenant updates', function () {
    $context = app(TenantContext::class);
    $tenantA = Tenant::create([
        'name' => 'Isolation Bakery A',
        'currency_code' => 'BDT',
        'timezone' => 'Asia/Dhaka',
    ]);
    $tenantB = Tenant::create([
        'name' => 'Isolation Bakery B',
        'currency_code' => 'BDT',
        'timezone' => 'Asia/Dhaka',
    ]);

    $context->set($tenantA);
    $branchA = Branch::create([
        'code' => 'A01',
        'name' => 'Branch A',
        'timezone' => 'Asia/Dhaka',
    ]);

    $context->set($tenantB);
    $branchB = Branch::create([
        'code' => 'B01',
        'name' => 'Branch B',
        'timezone' => 'Asia/Dhaka',
    ]);
    $sequenceB = DeviceSequence::create([
        'branch_id' => $branchB->getKey(),
        'device_code' => 'DV01',
        'last_number' => 1,
    ]);

    $context->set($tenantA);

    expect(DeviceSequence::query()->whereKey($sequenceB->getKey())->exists())->toBeFalse()
        ->and(DeviceSequence::query()->count())->toBe(0)
        ->and(fn () => $sequenceB->update(['last_number' => 2]))
        ->toThrow(LogicException::class, 'cannot be saved outside its tenant context');

    $sequenceA = DeviceSequence::create([
        'tenant_id' => $tenantB->getKey(),
        'branch_id' => $branchA->getKey(),
        'device_code' => 'DV01',
        'last_number' => 0,
    ]);

    expect($sequenceA->tenant_id)->toBe($tenantA->getKey());
});
