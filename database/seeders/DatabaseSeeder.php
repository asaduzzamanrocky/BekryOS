<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $context = app(TenantContext::class);

        $tenants = [
            [
                'name' => 'Sweet Crumbs Bakery',
                'branches' => [
                    ['code' => 'BR01', 'name' => 'Barishal Sadar'],
                    ['code' => 'BR02', 'name' => 'Dhaka Dhanmondi'],
                ],
            ],
            [
                'name' => 'Other Bakery',
                'branches' => [
                    ['code' => 'OT01', 'name' => 'Other Bakery Branch'],
                ],
            ],
        ];

        foreach ($tenants as $tenantData) {
            $tenant = Tenant::updateOrCreate(
                ['name' => $tenantData['name']],
                ['currency_code' => 'BDT', 'timezone' => 'Asia/Dhaka'],
            );
            $context->set($tenant);

            foreach ($tenantData['branches'] as $branchData) {
                Branch::updateOrCreate(
                    ['tenant_id' => $tenant->getKey(), 'code' => $branchData['code']],
                    ['name' => $branchData['name'], 'timezone' => 'Asia/Dhaka'],
                );
            }

            setPermissionsTeamId($tenant->getKey());

            foreach (['Owner', 'Manager', 'Cashier'] as $roleName) {
                Role::findOrCreate($roleName, 'web');
            }
        }

        $tenant = Tenant::query()->where('name', 'Sweet Crumbs Bakery')->firstOrFail();
        $context->set($tenant);
        $branches = $tenant->branches()->get();
        $categories = collect([
            'Breads',
            'Cakes',
            'Pastries',
            'Cookies',
            'Drinks',
        ])->mapWithKeys(fn (string $name): array => [
            $name => Category::updateOrCreate(['name' => $name]),
        ]);
        $catalog = [
            ['sku' => 'BRD-001', 'name' => 'Milk Bread', 'category' => 'Breads', 'prices' => ['BR01' => '80.00', 'BR02' => '85.00']],
            ['sku' => 'BRD-002', 'name' => 'Sourdough Loaf', 'category' => 'Breads', 'prices' => ['BR01' => '220.00', 'BR02' => '230.00']],
            ['sku' => 'PST-001', 'name' => 'Butter Croissant', 'category' => 'Pastries', 'prices' => ['BR01' => '120.00', 'BR02' => '125.00']],
            ['sku' => 'CKE-001', 'name' => 'Chocolate Fudge Cake', 'category' => 'Cakes', 'prices' => ['BR01' => '1500.00', 'BR02' => '1550.00']],
            ['sku' => 'CKE-002', 'name' => 'Red Velvet Slice', 'category' => 'Cakes', 'prices' => ['BR01' => '220.00', 'BR02' => '230.00']],
            ['sku' => 'CKE-003', 'name' => 'Vanilla Sponge Cake', 'category' => 'Cakes', 'prices' => ['BR01' => '1200.00', 'BR02' => '1250.00']],
            ['sku' => 'PST-002', 'name' => 'Chicken Puff', 'category' => 'Pastries', 'prices' => ['BR01' => '90.00', 'BR02' => '95.00']],
            ['sku' => 'PST-003', 'name' => 'Danish Pastry', 'category' => 'Pastries', 'prices' => ['BR01' => '150.00', 'BR02' => '155.00']],
            ['sku' => 'CKI-001', 'name' => 'Chocolate Chip Cookie', 'category' => 'Cookies', 'prices' => ['BR01' => '60.00', 'BR02' => '65.00']],
            ['sku' => 'CKI-002', 'name' => 'Butter Cookies', 'category' => 'Cookies', 'prices' => ['BR01' => '180.00', 'BR02' => '185.00']],
            ['sku' => 'DRK-001', 'name' => 'Cold Coffee', 'category' => 'Drinks', 'prices' => ['BR01' => '150.00', 'BR02' => '160.00']],
            ['sku' => 'DRK-002', 'name' => 'Mango Lassi', 'category' => 'Drinks', 'prices' => ['BR01' => '130.00', 'BR02' => '140.00']],
        ];

        foreach ($catalog as $item) {
            $product = Product::updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $categories[$item['category']]->getKey(),
                    'name' => $item['name'],
                    'image_url' => null,
                    'is_active' => true,
                ],
            );

            foreach ($branches as $branch) {
                ProductBranchPrice::updateOrCreate(
                    [
                        'branch_id' => $branch->getKey(),
                        'product_id' => $product->getKey(),
                    ],
                    [
                        'price' => $item['prices'][$branch->code],
                        'currency_code' => $tenant->currency_code,
                    ],
                );
            }
        }

        $owner = User::updateOrCreate(
            ['email' => 'owner@bakeryos.test'],
            [
                'name' => 'Sweet Crumbs Owner',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $owner->tenants()->syncWithoutDetaching([
            $tenant->getKey() => ['role' => 'owner'],
        ]);

        foreach ($branches as $branch) {
            $owner->branches()->syncWithoutDetaching([
                $branch->getKey() => ['tenant_id' => $tenant->getKey()],
            ]);
        }

        setPermissionsTeamId($tenant->getKey());
        $owner->assignRole(Role::findOrCreate('Owner', 'web'));
        setPermissionsTeamId(null);
        $context->clear();
    }
}
