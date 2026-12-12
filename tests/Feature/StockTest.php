<?php

use App\Models\Product;
use App\Services\Stock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use App\Services\TenantContext;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    app(TenantContext::class)->set(demoTenant(), demoBranch('BR01'));
});

it('adds daily stock and undo reverses it as an adjustment', function () {
    $branch = demoBranch('BR01');
    $product = Product::query()->whereHas('branchPrices', fn ($query) => $query->where('branch_id', $branch->id))->firstOrFail();
    $product->update(['track_stock' => true, 'shelf_life_hours' => 48, 'stock_unit' => 'piece']);
    $stock = app(Stock::class);

    $batch = $stock->add(
        demoTenant()->id,
        $branch->id,
        $product,
        demoUser('cashier1'),
        20,
        null,
        null,
        80,
        'Morning batch',
    );

    expect((float) $batch->quantity_remaining)->toBe(20.0)
        ->and((float) abs($batch->expires_at->diffInHours($batch->manufactured_at)))->toBe(48.0);

    $stock->undoProduction($batch, demoUser('cashier1'));

    expect((float) $batch->fresh()->quantity_remaining)->toBe(0.0)
        ->and(DB::table('stock_movements')->where('source_id', $batch->id)->where('type', 'adjustment')->exists())->toBeTrue();
});

it('deducts FEFO batches and blocks expired stock', function () {
    $branch = demoBranch('BR01');
    $product = Product::query()->whereHas('branchPrices', fn ($query) => $query->where('branch_id', $branch->id))->firstOrFail();
    $product->update(['track_stock' => true, 'shelf_life_hours' => 48]);
    $stock = app(Stock::class);

    $early = $stock->add(demoTenant()->id, $branch->id, $product, demoUser('cashier1'), 5,
        now()->subDay()->toIso8601String(), now()->addDay()->toIso8601String());
    $late = $stock->add(demoTenant()->id, $branch->id, $product, demoUser('cashier1'), 10,
        now()->toIso8601String(), now()->addDays(3)->toIso8601String());

    $stock->deduct(demoTenant()->id, $branch->id, demoUser('cashier1'), $product, 7);

    expect((float) $early->fresh()->quantity_remaining)->toBe(0.0)
        ->and((float) $late->fresh()->quantity_remaining)->toBe(8.0);

    $expired = $stock->add(demoTenant()->id, $branch->id, $product, demoUser('cashier1'), 2,
        now()->subDays(3)->toIso8601String(), now()->subDay()->toIso8601String());
    $product->fresh();

    expect(fn () => $stock->deduct(demoTenant()->id, $branch->id, demoUser('cashier1'), $product, 12))
        ->toThrow(ValidationException::class);
});
