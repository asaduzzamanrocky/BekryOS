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

it('does not allow a tenant user to update or delete another tenant product', function () {
    [, , , , $user] = createCatalogForTenant('Catalog Bakery A', 'CA01', 'CAT-A-01');
    [, , , $foreignProduct] = createCatalogForTenant(
        'Catalog Bakery B',
        'CB01',
        'CAT-B-01',
    );

    $this->actingAs($user)
        ->delete("/products/{$foreignProduct->getKey()}")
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

it('redirects the former create and edit pages to the list', function (string $path, string $list) {
    [, , , , $user] = createCatalogForTenant('Catalog Bakery A', 'CA01', 'CAT-A-01');

    $this->actingAs($user)->get($path)->assertRedirect($list);
})->with([
    ['/products/create', '/products'],
    ['/products/1/edit', '/products'],
    ['/categories/create', '/categories'],
    ['/categories/1/edit', '/categories'],
]);

it('gives the product dialog its categories and active branch price', function () {
    [, $branch, $category, $product, $user] = createCatalogForTenant('Catalog Bakery A', 'CA01', 'CAT-A-01');
    createCatalogForTenant('Catalog Bakery B', 'CB01', 'CAT-B-01');
    DB::table('product_branch_prices')->insert([
        'tenant_id' => $branch->tenant_id,
        'branch_id' => $branch->getKey(),
        'product_id' => $product->getKey(),
        'price' => '50.00',
        'currency_code' => 'BDT',
    ]);

    $this->actingAs($user)->get('/products')->assertInertia(fn ($page) => $page
        ->has('categories', 1)
        ->where('categories.0.id', $category->getKey())
        ->has('priceBranches', 1)
        ->where('priceBranches.0.id', $branch->getKey())
        ->where('products.data.0.category_id', $category->getKey())
        ->where("products.data.0.prices.{$branch->getKey()}", '50.00'));
});

it('returns to the same list page with errors or a toast after saving', function () {
    [, , $category, , $user] = createCatalogForTenant('Catalog Bakery A', 'CA01', 'CAT-A-01');
    $payload = [
        'category_id' => $category->getKey(),
        'sku' => 'CAT-A-01',
        'name' => 'Duplicate SKU',
        'image_url' => null,
        'is_active' => true,
        'price' => '10.00',
    ];

    $this->actingAs($user)->from('/products?page=2')->post('/products', $payload)
        ->assertRedirect('/products?page=2')
        ->assertSessionHasErrors('sku');

    $this->from('/products?page=2')->post('/products', [...$payload, 'sku' => 'CAT-A-03'])
        ->assertRedirect('/products?page=2')
        ->assertSessionHasNoErrors();
});

it('saves a price for each branch in the all branches view and ignores other branches', function () {
    [$foreignTenant, $foreignBranch] = createCatalogForTenant('Catalog Bakery B', 'CB01', 'CAT-B-01');
    [$tenant, $branchOne, $category, $product, $user] = createCatalogForTenant('Catalog Bakery A', 'CA01', 'CAT-A-01');
    $branchTwo = Branch::create(['code' => 'CA02', 'name' => 'Second Branch', 'timezone' => 'Asia/Dhaka']);
    $payload = [
        'category_id' => $category->getKey(),
        'sku' => 'CAT-A-01',
        'name' => 'Priced cake',
        'image_url' => null,
        'is_active' => true,
    ];

    $this->actingAs($user)->withSession(['all_branches' => true])
        ->put("/products/{$product->getKey()}", [...$payload, 'prices' => [
            $branchOne->getKey() => '100.00',
            $branchTwo->getKey() => '110.50',
            $foreignBranch->getKey() => '1.00',
        ]])
        ->assertSessionHasNoErrors();

    $prices = fn () => DB::table('product_branch_prices')
        ->where('product_id', $product->getKey())
        ->orderBy('branch_id')
        ->pluck('price', 'branch_id')
        ->map(fn ($price) => (float) $price)
        ->all();

    expect($prices())->toBe([
        $branchOne->getKey() => 100.0,
        $branchTwo->getKey() => 110.5,
    ]);

    $this->put("/products/{$product->getKey()}", [...$payload, 'prices' => [
        $branchOne->getKey() => '100.00',
        $branchTwo->getKey() => null,
    ]])->assertSessionHasNoErrors();

    expect($prices())->toBe([$branchOne->getKey() => 100.0]);

    $this->put("/products/{$product->getKey()}", [...$payload, 'prices' => [
        $branchOne->getKey() => '-5',
        $branchTwo->getKey() => '110.50',
    ]])->assertSessionHasErrors("prices.{$branchOne->getKey()}");
});
