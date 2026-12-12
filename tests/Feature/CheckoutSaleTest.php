<?php

use App\Models\AccountingAccount;
use App\Models\Branch;
use App\Models\Category;
use App\Models\DeliveryOrder;
use App\Models\DeliveryRider;
use App\Models\DeliveryZone;
use App\Models\DeviceSequence;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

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

it('requires TrxID and sender details for a tenant-configured custom wallet', function () {
    [$product, $user] = createCheckoutTestCatalog();
    $branch = app(TenantContext::class)->branchOrFail();
    $account = AccountingAccount::where('branch_id', $branch->id)->where('code', '1020')->firstOrFail();
    $method = PaymentMethod::create([
        'code' => 'custom_wallet', 'name_en' => 'Custom Wallet', 'name_bn' => 'কাস্টম ওয়ালেট',
        'type' => 'mobile_wallet', 'wallet_number' => '01712345678', 'account_kind' => 'merchant',
        'requires_trx_id' => true, 'accounting_account_id' => $account->id,
    ]);
    $method->branches()->attach($branch->id, ['is_active' => true]);
    $payload = [
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
        'payment_method' => 'custom_wallet',
        'payment_reference' => 'TXN-123',
    ];

    $this->actingAs($user)->postJson('/api/v1/pos/sales', $payload)
        ->assertJsonValidationErrors('sender_number');
    $this->actingAs($user)->postJson('/api/v1/pos/sales', [...$payload, 'sender_number' => '01711111111'])
        ->assertCreated();

    $this->assertDatabaseHas('payments', [
        'method' => 'custom_wallet',
        'reference' => 'TXN-123',
        'sender_number' => '8801711111111',
    ]);
});

it('rejects split totals that differ from the sale and accepts exact active-method splits', function () {
    [$product, $user] = createCheckoutTestCatalog();
    $branch = app(TenantContext::class)->branchOrFail();
    $card = PaymentMethod::where('tenant_id', $branch->tenant_id)->where('code', 'card')->firstOrFail();
    $card->branches()->updateExistingPivot($branch->id, ['is_active' => true]);
    $payload = [
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
        'payment_method' => 'card',
        'payments' => [
            ['method' => 'cash', 'amount_paisa' => 6000],
            ['method' => 'card', 'amount_paisa' => 4000],
        ],
    ];

    $this->actingAs($user)->postJson('/api/v1/pos/sales', [
        ...$payload,
        'payments' => [
            ['method' => 'cash', 'amount_paisa' => 6000],
            ['method' => 'card', 'amount_paisa' => 3000],
        ],
    ])->assertJsonValidationErrors('payments');
    $this->actingAs($user)->postJson('/api/v1/pos/sales', $payload)->assertCreated();
    expect((int) Payment::where('method', 'cash')->sum('amount'))->toBe(60)
        ->and((int) Payment::where('method', 'card')->sum('amount'))->toBe(40);
});

it('adds a customer-paid payment fee and balances it to other income', function () {
    [$product, $user] = createCheckoutTestCatalog();
    $branch = app(TenantContext::class)->branchOrFail();
    $method = PaymentMethod::where('tenant_id', $branch->tenant_id)->where('code', 'card')->firstOrFail();
    $method->update(['fee_percent' => '2.50', 'customer_pays_fee' => true]);
    $method->branches()->updateExistingPivot($branch->id, ['is_active' => true]);

    $response = $this->actingAs($user)->postJson('/api/v1/pos/sales', [
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
        'payment_method' => 'card',
    ])->assertCreated()
        ->assertJsonPath('payment_fee_paisa', 250)
        ->assertJsonPath('amount_due_paisa', 10250);

    expect((int) round((float) Payment::value('amount') * 100))->toBe(10250)
        ->and((int) round((float) Payment::value('fee_amount') * 100))->toBe(250);
    $entryId = DB::table('accounting_entries')->where('source_type', 'sale')->value('id');
    $this->assertDatabaseHas('accounting_lines', [
        'entry_id' => $entryId,
        'account_id' => AccountingAccount::where('branch_id', $branch->id)->where('subtype', 'other_income')->value('id'),
        'credit' => '2.50',
    ]);
});

it('posts card payments to clearing and VAT to the payable account', function () {
    [$product, $user] = createCheckoutTestCatalog();
    $branch = app(TenantContext::class)->branchOrFail();
    $tenant = app(TenantContext::class)->tenantOrFail();
    $tenant->settings()->create([
        'vat_rate' => '7.50',
        'prices_include_vat' => false,
    ]);

    $card = PaymentMethod::where('tenant_id', $branch->tenant_id)
        ->where('code', 'card')
        ->firstOrFail();
    $card->branches()->updateExistingPivot($branch->id, ['is_active' => true]);

    $saleId = $this->actingAs($user)->postJson('/api/v1/pos/sales', [
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
        'payment_method' => 'card',
    ])->assertCreated()
        ->assertJsonPath('vat_paisa', 750)
        ->assertJsonPath('total_paisa', 10750)
        ->json('uuid');

    $sale = Sale::where('uuid', $saleId)->firstOrFail();
    $entryId = DB::table('accounting_entries')
        ->where('source_type', 'sale')
        ->where('source_id', $sale->id)
        ->value('id');
    $cardAccountId = AccountingAccount::where('branch_id', $branch->id)
        ->where('subtype', 'card_clearing')
        ->value('id');
    $vatAccountId = AccountingAccount::where('branch_id', $branch->id)
        ->where('subtype', 'vat_payable')
        ->value('id');

    $this->assertDatabaseHas('accounting_lines', [
        'entry_id' => $entryId,
        'account_id' => $cardAccountId,
        'debit' => '107.50',
        'credit' => '0.00',
    ]);
    $this->assertDatabaseHas('accounting_lines', [
        'entry_id' => $entryId,
        'account_id' => $vatAccountId,
        'debit' => '0.00',
        'credit' => '7.50',
    ]);
});

it('backfills missing sale entries idempotently', function () {
    [$product, $user] = createCheckoutTestCatalog();
    $saleId = $this->actingAs($user)->postJson('/api/v1/pos/sales', [
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
        'cash_tendered_paisa' => 10000,
    ])->assertCreated()->json('uuid');

    $sale = Sale::where('uuid', $saleId)->firstOrFail();
    $entryId = DB::table('accounting_entries')
        ->where('source_type', 'sale')
        ->where('source_id', $sale->id)
        ->value('id');
    DB::table('accounting_lines')->where('entry_id', $entryId)->delete();
    DB::table('accounting_entries')->where('id', $entryId)->delete();

    expect(Artisan::call('accounting:backfill'))->toBe(0)
        ->and(Artisan::call('accounting:backfill'))->toBe(0)
        ->and(DB::table('accounting_entries')
            ->where('source_type', 'sale')
            ->where('source_id', $sale->id)
            ->count())->toBe(1);
});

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

it('creates delivery sales with the zone charge and defers COD posting until settlement', function () {
    [$product, $user] = createCheckoutTestCatalog();
    $branch = app(TenantContext::class)->branchOrFail();
    $zone = DeliveryZone::create([
        'branch_id' => $branch->id,
        'name' => 'Central',
        'charge' => '25.00',
    ]);

    $uuid = $this->actingAs($user)->postJson('/api/v1/pos/sales', [
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
        'order_type' => 'delivery',
        'customer_name' => 'Test Customer',
        'customer_phone' => '01711111111',
        'delivery_address' => '123 Test Road',
        'delivery_zone_id' => $zone->id,
        'delivery_scheduled_at' => now()->addDay()->toDateTimeString(),
        'delivery_time_slot' => 'Morning',
        'payment_mode' => 'cod',
    ])->assertCreated()
        ->assertJsonPath('total_paisa', 12500)
        ->assertJsonPath('amount_due_paisa', 12500)
        ->assertJsonPath('cash_tendered_paisa', 0)
        ->assertJsonPath('payment_method', 'cod')
        ->json('uuid');

    $sale = Sale::where('uuid', $uuid)->firstOrFail();
    $order = DeliveryOrder::where('sale_id', $sale->id)->firstOrFail();
    expect($order->payment_mode)->toBe('cod')
        ->and($order->cod_amount)->toBe('125.00')
        ->and(Payment::where('sale_id', $sale->id)->count())->toBe(0)
        ->and(DB::table('cash_movements')->where('sale_id', $sale->id)->count())->toBe(0);

    $entryId = DB::table('accounting_entries')
        ->where('source_type', 'sale')
        ->where('source_id', $sale->id)
        ->value('id');
    $this->assertDatabaseHas('accounting_lines', [
        'entry_id' => $entryId,
        'account_id' => AccountingAccount::where('branch_id', $branch->id)
            ->where('subtype', 'cod_receivable')
            ->value('id'),
        'debit' => '125.00',
        'credit' => '0.00',
    ]);
    $this->assertDatabaseHas('accounting_lines', [
        'entry_id' => $entryId,
        'account_id' => AccountingAccount::where('branch_id', $branch->id)
            ->where('subtype', 'delivery_income')
            ->value('id'),
        'debit' => '0.00',
        'credit' => '25.00',
    ]);

    $cashAccount = AccountingAccount::where('branch_id', $branch->id)
        ->where('subtype', 'cash')
        ->firstOrFail();
    $this->actingAs($user)
        ->post("/deliveries/{$order->id}/settle-cod", ['account_id' => $cashAccount->id])
        ->assertRedirect();
    expect(DeliveryOrder::findOrFail($order->id)->cod_settled_at)->not->toBeNull();
    $settlementId = DB::table('accounting_entries')
        ->where('source_type', 'cod_settlement')
        ->where('source_id', $order->id)
        ->value('id');
    $this->assertDatabaseHas('accounting_lines', [
        'entry_id' => $settlementId,
        'account_id' => $cashAccount->id,
        'debit' => '125.00',
        'credit' => '0.00',
    ]);
    $this->assertDatabaseHas('accounting_lines', [
        'entry_id' => $settlementId,
        'account_id' => AccountingAccount::where('branch_id', $branch->id)
            ->where('subtype', 'cod_receivable')
            ->value('id'),
        'debit' => '0.00',
        'credit' => '125.00',
    ]);
});

it('rolls back both the sale and delivery order when delivery checkout fails', function () {
    [$product, $user] = createCheckoutTestCatalog();
    $branch = app(TenantContext::class)->branchOrFail();
    $zone = DeliveryZone::create([
        'branch_id' => $branch->id,
        'name' => 'Central',
        'charge' => '25.00',
    ]);
    $event = 'eloquent.creating: '.SaleItem::class;
    Event::listen($event, static function (): never {
        throw new RuntimeException('Simulated sale item insert failure.');
    });

    try {
        $this->actingAs($user)->postJson('/api/v1/pos/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'order_type' => 'delivery',
            'customer_name' => 'Test Customer',
            'customer_phone' => '01711111111',
            'delivery_address' => '123 Test Road',
            'delivery_zone_id' => $zone->id,
            'delivery_scheduled_at' => now()->addDay()->toDateTimeString(),
            'delivery_time_slot' => 'Morning',
            'payment_mode' => 'cod',
        ])->assertInternalServerError();
    } finally {
        Event::forget($event);
    }

    expect(Sale::count())->toBe(0)
        ->and(DeliveryOrder::count())->toBe(0)
        ->and(DB::table('accounting_entries')->count())->toBe(0);
});

it('rejects delivery zones from another tenant', function () {
    [$product, $user] = createCheckoutTestCatalog();
    $context = app(TenantContext::class);
    $otherTenant = Tenant::create([
        'name' => 'Other Bakery',
        'currency_code' => 'BDT',
        'timezone' => 'Asia/Dhaka',
    ]);
    $context->set($otherTenant);
    $otherBranch = Branch::create([
        'code' => 'OT01',
        'name' => 'Other Branch',
        'timezone' => 'Asia/Dhaka',
    ]);
    $foreignZone = DeliveryZone::create([
        'branch_id' => $otherBranch->id,
        'name' => 'Foreign',
        'charge' => '5.00',
    ]);
    $context->set(Tenant::where('name', 'Checkout Test Bakery')->firstOrFail());
    $context->set(
        Tenant::where('name', 'Checkout Test Bakery')->firstOrFail(),
        Branch::where('code', 'CO01')->firstOrFail(),
    );

    $this->actingAs($user)->postJson('/api/v1/pos/sales', [
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
        'order_type' => 'delivery',
        'customer_name' => 'Test Customer',
        'customer_phone' => '01711111111',
        'delivery_address' => '123 Test Road',
        'delivery_zone_id' => $foreignZone->id,
        'delivery_scheduled_at' => now()->addDay()->toDateTimeString(),
        'delivery_time_slot' => 'Morning',
        'payment_mode' => 'cod',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('delivery_zone_id');

    expect(Sale::count())->toBe(0);
});

it('records delivery assignment and status changes in order history', function () {
    [$product, $user] = createCheckoutTestCatalog();
    $branch = app(TenantContext::class)->branchOrFail();
    $zone = DeliveryZone::create([
        'branch_id' => $branch->id,
        'name' => 'Central',
        'charge' => '25.00',
    ]);
    $this->actingAs($user)->postJson('/api/v1/pos/sales', [
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
        'order_type' => 'delivery',
        'customer_name' => 'Test Customer',
        'customer_phone' => '01711111111',
        'delivery_address' => '123 Test Road',
        'delivery_zone_id' => $zone->id,
        'delivery_scheduled_at' => now()->addDay()->toDateTimeString(),
        'delivery_time_slot' => 'Morning',
        'cash_tendered_paisa' => 12500,
    ])->assertCreated();
    $order = DeliveryOrder::query()->firstOrFail();
    $this->actingAs($user)
        ->get('/deliveries')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('deliveries/index')
            ->has('orders', 1)
            ->has('settlementAccounts')
            ->where('currencyCode', 'BDT'));
    $rider = DeliveryRider::create([
        'branch_id' => $branch->id,
        'name' => 'Rider One',
        'phone' => '01722222222',
        'is_active' => true,
    ]);

    $this->actingAs($user)->patch("/deliveries/{$order->id}/assignment", [
        'assignment_type' => 'rider',
        'rider_id' => $rider->id,
    ])->assertRedirect();
    $this->actingAs($user)->patch("/deliveries/{$order->id}/status", [
        'status' => 'out_for_delivery',
        'note' => 'Rider departed.',
    ])->assertRedirect();

    expect(DeliveryOrder::findOrFail($order->id)->rider_id)->toBe($rider->id)
        ->and($order->history()->count())->toBe(2)
        ->and($order->history()->latest('id')->value('status'))->toBe('out_for_delivery')
        ->and($order->history()->latest('id')->value('note'))->toBe('Rider departed.');
});
