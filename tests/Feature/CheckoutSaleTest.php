<?php

use App\Models\Branch;
use App\Models\Category;
use App\Models\DeviceSequence;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

/**
 * @return array{Product, User}
 */
function createCheckoutTestCatalog(): array
{
    $tenant = Tenant::create([
        'name' => 'Checkout Test Bakery',
        'currency_code' => 'BDT',
        'timezone' => 'Asia/Dhaka',
    ]);
    app(TenantContext::class)->set($tenant);

    $branch = Branch::create([
        'code' => 'CO01',
        'name' => 'Checkout Test Branch',
        'timezone' => 'Asia/Dhaka',
    ]);
    $category = Category::create(['name' => 'Checkout Test Bakes']);
    $product = Product::create([
        'category_id' => $category->getKey(),
        'sku' => 'CO-001',
        'name' => 'Checkout Croissant',
        'is_active' => true,
    ]);
    ProductBranchPrice::create([
        'branch_id' => $branch->getKey(),
        'product_id' => $product->getKey(),
        'price' => '100.00',
        'currency_code' => 'BDT',
    ]);

    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->tenants()->attach($tenant, ['role' => 'owner']);
    $user->branches()->attach($branch, ['tenant_id' => $tenant->getKey()]);

    openCash($user, $branch);

    return [$product, $user];
}

it('ignores a tampered client price and stores the branch price snapshot', function () {
    [$product, $user] = createCheckoutTestCatalog();

    $this->actingAs($user)
        ->postJson('/api/v1/pos/sales', [
            'items' => [[
                'product_id' => $product->getKey(),
                'quantity' => 2,
                'price_paisa' => 1,
            ]],
            'cash_tendered_paisa' => 20000,
        ])
        ->assertCreated()
        ->assertJsonPath('items.0.unit_price_paisa', 10000)
        ->assertJsonPath('total_paisa', 20000);

    expect(SaleItem::query()->firstOrFail()->unit_price)->toBe('100.00');
});

it('allocates increasing unique invoice numbers for the active branch', function () {
    [$product, $user] = createCheckoutTestCatalog();
    $payload = [
        'items' => [['product_id' => $product->getKey(), 'quantity' => 1]],
        'cash_tendered_paisa' => 10000,
    ];

    $first = $this->actingAs($user)
        ->postJson('/api/v1/pos/sales', $payload)
        ->assertCreated()
        ->json('invoice_no');
    $second = $this->actingAs($user)
        ->postJson('/api/v1/pos/sales', $payload)
        ->assertCreated()
        ->json('invoice_no');

    expect($first)->toBe('CO01-DV01-000001')
        ->and($second)->toBe('CO01-DV01-000002')
        ->and(Sale::query()->distinct()->count('invoice_no'))->toBe(2);
});

it('rolls back the sequence, sale, items, and payment when an item insert fails', function () {
    [$product, $user] = createCheckoutTestCatalog();
    $event = 'eloquent.creating: '.SaleItem::class;
    Event::listen($event, static function (): never {
        throw new RuntimeException('Simulated sale item insert failure.');
    });

    try {
        $this->actingAs($user)
            ->postJson('/api/v1/pos/sales', [
                'items' => [[
                    'product_id' => $product->getKey(),
                    'quantity' => 1,
                ]],
                'cash_tendered_paisa' => 10000,
            ])
            ->assertInternalServerError();
    } finally {
        Event::forget($event);
    }

    expect(Sale::query()->count())->toBe(0)
        ->and(SaleItem::query()->count())->toBe(0)
        ->and(Payment::query()->count())->toBe(0)
        ->and(DeviceSequence::query()->count())->toBe(0);
});

it('merges duplicate product lines into one sale item', function () {
    [$product, $user] = createCheckoutTestCatalog();

    $this->actingAs($user)
        ->postJson('/api/v1/pos/sales', [
            'items' => [
                ['product_id' => $product->getKey(), 'quantity' => 2],
                ['product_id' => $product->getKey(), 'quantity' => 3],
            ],
            'cash_tendered_paisa' => 50000,
        ])
        ->assertCreated()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.quantity', 5)
        ->assertJsonPath('total_paisa', 50000);

    expect(SaleItem::query()->count())->toBe(1)
        ->and(SaleItem::query()->firstOrFail()->quantity)->toBe(5);
});

it('rejects duplicate lines whose merged quantity exceeds the line limit', function () {
    [$product, $user] = createCheckoutTestCatalog();

    $this->actingAs($user)
        ->postJson('/api/v1/pos/sales', [
            'items' => [
                ['product_id' => $product->getKey(), 'quantity' => 999],
                ['product_id' => $product->getKey(), 'quantity' => 1],
            ],
            'cash_tendered_paisa' => 999999999,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items');

    expect(Sale::query()->count())->toBe(0);
});
