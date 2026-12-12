<?php

use App\Models\Branch;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @return array{Branch, Product, User}
 */
function createPosTestCatalog(): array
{
    $tenant = Tenant::create([
        'name' => 'POS Test Bakery',
        'currency_code' => 'BDT',
        'timezone' => 'Asia/Dhaka',
    ]);
    app(TenantContext::class)->set($tenant);

    $branch = Branch::create([
        'code' => 'POS01',
        'name' => 'POS Test Branch',
        'timezone' => 'Asia/Dhaka',
    ]);
    $category = Category::create(['name' => 'POS Test Bakes']);
    $product = Product::create([
        'category_id' => $category->getKey(),
        'sku' => 'POS-001',
        'name' => 'Test Croissant',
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

    return [$branch, $product, $user];
}

it('returns only active branch-priced products from the POS catalog API', function () {
    [, $product, $user] = createPosTestCatalog();

    $this->actingAs($user)
        ->getJson('/api/v1/pos/catalog')
        ->assertOk()
        ->assertJsonPath('products.0.id', $product->getKey())
        ->assertJsonPath('products.0.price_paisa', 10000)
        ->assertJsonPath('branch.code', 'POS01');
});

it('checks out a cash sale using the branch price and records the payment', function () {
    [, $product, $user] = createPosTestCatalog();

    $response = $this->actingAs($user)
        ->postJson('/api/v1/pos/sales', [
            'items' => [[
                'product_id' => $product->getKey(),
                'quantity' => 2,
            ]],
            'discount_paisa' => 100,
            'cash_tendered_paisa' => 25000,
        ])
        ->assertCreated()
        ->assertJsonPath('invoice_no', 'POS01-DV01-000001')
        ->assertJsonPath('items.0.unit_price_paisa', 10000)
        ->assertJsonPath('total_paisa', 19900)
        ->assertJsonPath('change_paisa', 5100);

    expect(Sale::query()->count())->toBe(1)
        ->and(SaleItem::query()->count())->toBe(1)
        ->and(Payment::query()->count())->toBe(1)
        ->and(SaleItem::query()->firstOrFail()->unit_price)->toBe('100.00')
        ->and($response->json('uuid'))->toBeString();
});
