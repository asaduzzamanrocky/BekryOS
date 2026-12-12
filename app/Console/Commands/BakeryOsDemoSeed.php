<?php

namespace App\Console\Commands;

use App\Actions\Cash\OpenShift;
use App\Actions\Sales\CheckoutSale;
use App\Models\AccountingTransaction;
use App\Models\Branch;
use App\Models\CashShift;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Accounting;
use App\Services\AccountResolver;
use App\Services\Stock;
use App\Services\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class BakeryOsDemoSeed extends Command
{
    protected $signature = 'bakeryos:demo-seed {--force : Seed the demo bakery even when data already exists}';

    protected $description = 'Create the BakeryOS demo bakery and print temporary login passwords';

    private const TENANT_NAME = 'Sweet Crumbs Bakery';

    /** @var list<array{sku: string, name: string, category: string, price: int, shelf_life: int}> */
    private const PRODUCTS = [
        ['sku' => 'BRD-001', 'name' => 'Milk Bread', 'category' => 'Breads', 'price' => 80, 'shelf_life' => 48],
        ['sku' => 'BRD-002', 'name' => 'Sourdough Loaf', 'category' => 'Breads', 'price' => 220, 'shelf_life' => 72],
        ['sku' => 'BRD-003', 'name' => 'Brown Bread', 'category' => 'Breads', 'price' => 110, 'shelf_life' => 48],
        ['sku' => 'BRD-004', 'name' => 'Garlic Bread', 'category' => 'Breads', 'price' => 140, 'shelf_life' => 24],
        ['sku' => 'BRD-005', 'name' => 'Dinner Roll', 'category' => 'Breads', 'price' => 35, 'shelf_life' => 24],
        ['sku' => 'CKE-001', 'name' => 'Chocolate Fudge Cake', 'category' => 'Cakes', 'price' => 1500, 'shelf_life' => 72],
        ['sku' => 'CKE-002', 'name' => 'Red Velvet Slice', 'category' => 'Cakes', 'price' => 220, 'shelf_life' => 48],
        ['sku' => 'CKE-003', 'name' => 'Vanilla Sponge Cake', 'category' => 'Cakes', 'price' => 1200, 'shelf_life' => 72],
        ['sku' => 'CKE-004', 'name' => 'Black Forest Cake', 'category' => 'Cakes', 'price' => 1400, 'shelf_life' => 72],
        ['sku' => 'CKE-005', 'name' => 'Cup Cake', 'category' => 'Cakes', 'price' => 70, 'shelf_life' => 48],
        ['sku' => 'PST-001', 'name' => 'Butter Croissant', 'category' => 'Pastries', 'price' => 120, 'shelf_life' => 24],
        ['sku' => 'PST-002', 'name' => 'Chicken Puff', 'category' => 'Pastries', 'price' => 90, 'shelf_life' => 24],
        ['sku' => 'PST-003', 'name' => 'Danish Pastry', 'category' => 'Pastries', 'price' => 150, 'shelf_life' => 24],
        ['sku' => 'PST-004', 'name' => 'Vegetable Roll', 'category' => 'Pastries', 'price' => 50, 'shelf_life' => 24],
        ['sku' => 'PST-005', 'name' => 'Chicken Sandwich', 'category' => 'Pastries', 'price' => 130, 'shelf_life' => 24],
        ['sku' => 'CKI-001', 'name' => 'Chocolate Chip Cookie', 'category' => 'Cookies', 'price' => 60, 'shelf_life' => 168],
        ['sku' => 'CKI-002', 'name' => 'Butter Cookies', 'category' => 'Cookies', 'price' => 180, 'shelf_life' => 168],
        ['sku' => 'CKI-003', 'name' => 'Nankhatai', 'category' => 'Cookies', 'price' => 160, 'shelf_life' => 168],
        ['sku' => 'DRK-001', 'name' => 'Cold Coffee', 'category' => 'Drinks', 'price' => 150, 'shelf_life' => 24],
        ['sku' => 'DRK-002', 'name' => 'Mango Lassi', 'category' => 'Drinks', 'price' => 130, 'shelf_life' => 24],
    ];

    public function handle(
        TenantContext $context,
        OpenShift $openShift,
        CheckoutSale $checkout,
        Stock $stock,
        Accounting $accounting,
        AccountResolver $accounts,
    ): int {
        if (! $this->option('force') && (Tenant::query()->exists() || User::query()->exists())) {
            $this->error('Database already contains data. Re-run with --force to seed or refresh only the demo bakery.');

            return self::FAILURE;
        }

        $passwords = [
            'owner@bakeryos.test' => Str::password(32, symbols: false),
            'manager1@bakeryos.test' => Str::password(32, symbols: false),
            'cashier1@bakeryos.test' => Str::password(32, symbols: false),
            'manager2@bakeryos.test' => Str::password(32, symbols: false),
            'cashier2@bakeryos.test' => Str::password(32, symbols: false),
        ];

        try {
            DB::transaction(function () use ($context, $openShift, $checkout, $stock, $accounting, $accounts, $passwords): void {
                $tenant = Tenant::query()->updateOrCreate(
                    ['name' => self::TENANT_NAME],
                    ['currency_code' => 'BDT', 'timezone' => 'Asia/Dhaka'],
                );
                $context->set($tenant);

                $branches = collect([
                    ['code' => 'BR01', 'name' => 'Barishal Sadar'],
                    ['code' => 'BR02', 'name' => 'Dhaka Dhanmondi'],
                ])->map(fn (array $branchData): Branch => Branch::query()->updateOrCreate(
                    ['tenant_id' => $tenant->id, 'code' => $branchData['code']],
                    ['name' => $branchData['name'], 'timezone' => 'Asia/Dhaka'],
                ));

                $users = $this->seedUsers($tenant, $branches, $passwords);
                $products = $this->seedProducts($tenant, $branches);

                foreach ($branches as $branch) {
                    $context->set($tenant, $branch);
                    $this->seedBranchSettings($branch);
                }

                if (! Sale::query()->where('customer_name', 'BakeryOS demo sample')->exists()) {
                    $this->seedSamples($tenant, $branches, $users, $products, $context, $openShift, $checkout, $stock, $accounting, $accounts);
                }
            });
        } finally {
            $context->clear();
            setPermissionsTeamId(null);
        }

        $this->info('Demo bakery is ready. Temporary passwords are shown once below; save them securely.');
        $this->table(['Login email', 'Temporary password'], collect($passwords)
            ->map(fn (string $password, string $email): array => [$email, $password])
            ->values()
            ->all());
        $this->warn('Use synthetic demo data only. Re-running with --force replaces these demo login passwords.');

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, Branch>  $branches
     * @param  array<string, string>  $passwords
     * @return array<string, User>
     */
    private function seedUsers(Tenant $tenant, $branches, array $passwords): array
    {
        $definitions = [
            'owner@bakeryos.test' => ['Sweet Crumbs Owner', 'Owner', ['BR01', 'BR02']],
            'manager1@bakeryos.test' => ['Shop 1 Manager', 'Manager', ['BR01']],
            'cashier1@bakeryos.test' => ['Shop 1 Cashier', 'Cashier', ['BR01']],
            'manager2@bakeryos.test' => ['Shop 2 Manager', 'Manager', ['BR02']],
            'cashier2@bakeryos.test' => ['Shop 2 Cashier', 'Cashier', ['BR02']],
        ];
        $byCode = $branches->keyBy('code');
        $users = [];
        setPermissionsTeamId($tenant->id);

        foreach ($definitions as $email => [$name, $roleName, $branchCodes]) {
            Role::findOrCreate($roleName, 'web');
            $user = User::query()->updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make($passwords[$email])],
            );
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->tenants()->syncWithoutDetaching([
                $tenant->id => ['role' => strtolower($roleName)],
            ]);
            $user->branches()->withoutGlobalScope('tenant')->syncWithPivotValues(
                $byCode->only($branchCodes)->pluck('id')->all(),
                ['tenant_id' => $tenant->id],
                false,
            );
            $user->syncRoles([$roleName]);
            $users[$email] = $user;
        }

        return $users;
    }

    /**
     * @param  Collection<int, Branch>  $branches
     * @return list<Product>
     */
    private function seedProducts(Tenant $tenant, $branches): array
    {
        $products = [];

        foreach (self::PRODUCTS as $item) {
            $category = Category::query()->firstOrCreate(['name' => $item['category']]);
            $product = Product::query()->updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $category->id,
                    'name' => $item['name'],
                    'is_active' => true,
                    'track_stock' => true,
                    'shelf_life_hours' => $item['shelf_life'],
                    'stock_unit' => 'piece',
                ],
            );
            $products[] = $product;

            foreach ($branches as $index => $branch) {
                ProductBranchPrice::query()->updateOrCreate(
                    ['branch_id' => $branch->id, 'product_id' => $product->id],
                    [
                        'price' => number_format($item['price'] * (1 + ($index * 0.05)), 2, '.', ''),
                        'currency_code' => $tenant->currency_code,
                        'low_stock_alert' => '5.000',
                    ],
                );
            }
        }

        return $products;
    }

    private function seedBranchSettings(Branch $branch): void
    {
        $branch->settings()->updateOrCreate([], [
            'address' => $branch->code === 'BR01' ? 'Sadar Road, Barishal (demo)' : 'Dhanmondi, Dhaka (demo)',
            'phone' => $branch->code === 'BR01' ? '01700000001' : '01700000002',
            'opening_hours' => '8:00 AM – 10:00 PM',
            'receipt_footer' => 'BakeryOS demo',
            'receipt_language' => 'both',
        ]);
        foreach (['cash', 'card', 'bkash', 'nagad', 'rocket'] as $code) {
            $methodId = PaymentMethod::query()->where('code', $code)->value('id');
            if ($methodId) {
                DB::table('branch_payment_methods')->updateOrInsert(
                    ['branch_id' => $branch->id, 'payment_method_id' => $methodId],
                    ['is_active' => true, 'updated_at' => now(), 'created_at' => now()],
                );
            }
        }

        DeliveryZone::query()->firstOrCreate(
            ['branch_id' => $branch->id, 'name' => 'Central demo zone'],
            ['charge' => '50.00'],
        );
    }

    /**
     * @param  Collection<int, Branch>  $branches
     * @param  array<string, User>  $users
     * @param  list<Product>  $products
     */
    private function seedSamples(
        Tenant $tenant,
        $branches,
        array $users,
        array $products,
        TenantContext $context,
        OpenShift $openShift,
        CheckoutSale $checkout,
        Stock $stock,
        Accounting $accounting,
        AccountResolver $accounts,
    ): void {
        foreach ($branches as $branchIndex => $branch) {
            $cashier = $users[$branchIndex === 0 ? 'cashier1@bakeryos.test' : 'cashier2@bakeryos.test'];
            $context->set($tenant, $branch);

            foreach ($products as $productIndex => $product) {
                $expiresAt = match ($productIndex) {
                    0 => now()->endOfDay(),
                    1 => now()->addDay()->endOfDay(),
                    default => now()->addHours((int) $product->shelf_life_hours),
                };
                $stock->add(
                    $tenant->id,
                    $branch->id,
                    $product,
                    $cashier,
                    30,
                    now()->subHours(6)->toDateTimeString(),
                    $expiresAt->toDateTimeString(),
                    (float) ProductBranchPrice::query()->where('branch_id', $branch->id)->where('product_id', $product->id)->value('price') * 0.4,
                    'BakeryOS demo stock',
                );
            }

            $shiftExists = CashShift::query()
                ->where('branch_id', $branch->id)
                ->where('open_user_id', $cashier->id)
                ->where('status', 'open')
                ->exists();
            if (! $shiftExists) {
                $register = $branch->registers()
                    ->where('is_active', true)
                    ->whereDoesntHave('openShift')
                    ->first();
                $register ??= $branch->registers()->create([
                    'name' => 'BakeryOS demo '.Str::upper(Str::random(6)),
                ]);
                $openShift->handle($cashier, $register->id, 100000);
            }
            $sampleProduct = $products[2];
            $price = ProductBranchPrice::query()
                ->where('branch_id', $branch->id)
                ->where('product_id', $sampleProduct->id)
                ->value('price');

            foreach (['cash', 'card', 'bkash', 'nagad'] as $method) {
                $zone = DeliveryZone::query()->where('branch_id', $branch->id)->firstOrFail();
                $isDelivery = $method === 'nagad';
                $checkout->handle(
                    $cashier,
                    [['product_id' => $sampleProduct->id, 'quantity' => 1]],
                    0,
                    (int) round((float) $price * 130),
                    $context,
                    $method,
                    in_array($method, ['bkash', 'nagad'], true) ? 'DEMO'.strtoupper($method) : null,
                    in_array($method, ['bkash', 'nagad'], true) ? '8801700000001' : null,
                    'BakeryOS demo sample',
                    '01700000001',
                    $isDelivery ? [
                        'order_type' => 'delivery',
                        'address' => 'Demo address, not a real customer',
                        'zone_id' => $zone->id,
                        'scheduled_at' => now()->addDay()->toDateTimeString(),
                        'time_slot' => '10:00–12:00',
                        'note' => 'Synthetic demo delivery',
                        'payment_mode' => 'paid',
                    ] : [],
                    false,
                );
            }

            $cash = $accounts->cash($tenant->id, $branch->id);
            $expense = $accounts->expense($tenant->id, $branch->id);
            $entry = $accounting->post($tenant->id, $branch->id, $cashier->id, 'demo_expense', $branch->id, 'Demo sample flour expense', [
                ['account_id' => $expense->id, 'debit' => '125.00'],
                ['account_id' => $cash->id, 'credit' => '125.00'],
            ]);
            AccountingTransaction::query()->firstOrCreate(
                ['entry_id' => $entry->id],
                [
                    'tenant_id' => $tenant->id,
                    'branch_id' => $branch->id,
                    'account_id' => $cash->id,
                    'kind' => 'expense',
                    'category' => 'Ingredients',
                    'amount' => '125.00',
                    'occurred_on' => now()->toDateString(),
                    'note' => 'BakeryOS demo sample expense',
                ],
            );
        }
    }
}
