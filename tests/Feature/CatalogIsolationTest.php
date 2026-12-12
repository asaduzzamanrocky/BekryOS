<?php

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * @return array{Tenant, Branch, Category, Product, User}
 */
function createCatalogForTenant(string $name, string $code, string $sku): array
{
    $tenant = Tenant::create([
        'name' => $name,
        'currency_code' => 'BDT',
        'timezone' => 'Asia/Dhaka',
    ]);
    app(TenantContext::class)->set($tenant);

    $branch = Branch::create([
        'code' => $code,
        'name' => "{$name} Branch",
        'timezone' => 'Asia/Dhaka',
    ]);
    $category = Category::create(['name' => "{$name} Cakes"]);
    $product = Product::create([
        'category_id' => $category->getKey(),
        'sku' => $sku,
        'name' => "{$name} Cake",
        'is_active' => true,
    ]);

    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->tenants()->attach($tenant, ['role' => 'owner']);
    $user->branches()->attach($branch, ['tenant_id' => $tenant->getKey()]);

    return [$tenant, $branch, $category, $product, $user];
}

it('lists only products belonging to the signed-in user tenant', function () {
    [, , , , $user] = createCatalogForTenant('Catalog Bakery A', 'CA01', 'CAT-A-01');
    createCatalogForTenant('Catalog Bakery B', 'CB01', 'CAT-B-01');

    $this->actingAs($user)
        ->get('/products')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.sku', 'CAT-A-01'));
});

it('does not allow a tenant user to view or update another tenant product', function () {
    [, , , , $user] = createCatalogForTenant('Catalog Bakery A', 'CA01', 'CAT-A-01');
    [, , , $foreignProduct] = createCatalogForTenant(
        'Catalog Bakery B',
        'CB01',
        'CAT-B-01',
    );

    $this->actingAs($user)
        ->get("/products/{$foreignProduct->getKey()}/edit")
        ->assertNotFound();

    $this->actingAs($user)
        ->put("/products/{$foreignProduct->getKey()}", [
            'category_id' => 1,
            'sku' => 'CAT-B-UPDATED',
            'name' => 'Updated foreign product',
            'image_url' => null,
            'is_active' => true,
            'price' => '500.00',
        ])
        ->assertNotFound();

    expect(DB::table('products')
        ->where('id', $foreignProduct->getKey())
        ->value('sku'))->toBe('CAT-B-01');
});

it('creates a product with a price scoped to the active branch', function () {
    [, $branch, $category, , $user] = createCatalogForTenant(
        'Catalog Bakery A',
        'CA01',
        'CAT-A-01',
    );

    $this->actingAs($user)
        ->post('/products', [
            'category_id' => $category->getKey(),
            'sku' => 'CAT-A-02',
            'name' => 'New bakery item',
            'image_url' => null,
            'is_active' => true,
            'price' => '123.45',
        ])
        ->assertRedirect('/products');

    $product = Product::query()->where('sku', 'CAT-A-02')->firstOrFail();
    $price = ProductBranchPrice::query()
        ->where('product_id', $product->getKey())
        ->firstOrFail();

    expect($price->branch_id)->toBe($branch->getKey())
        ->and($price->price)->toBe('123.45')
        ->and($price->currency_code)->toBe('BDT');
});
