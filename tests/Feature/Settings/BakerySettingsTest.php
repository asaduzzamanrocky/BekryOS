<?php

use App\Models\Branch;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('public');
});

/** @return array<string, mixed> */
function staffPayload(array $overrides = []): array
{
    return [
        'name' => 'New Cashier',
        'email' => 'new@bakeryos.test',
        'role' => 'cashier',
        'branch_ids' => [demoBranch('BR01')->getKey()],
        'is_active' => true,
        'password' => 'secret-password',
        ...$overrides,
    ];
}

it('opens each tab only for the roles allowed to use it', function (string $user, array $allowed) {
    foreach (['business', 'branches', 'receipt', 'tax', 'cash', 'sms', 'staff', 'audit', 'preferences', 'payments', 'delivery'] as $tab) {
        $this->actingAs(demoUser($user))
            ->get("/settings?tab={$tab}")
            ->assertStatus(in_array($tab, ['payments', 'delivery'], true)
                ? 302
                : (in_array($tab, $allowed, true) ? 200 : 403));
    }
})->with([
    'owner' => ['owner', ['business', 'branches', 'receipt', 'tax', 'payments', 'cash', 'delivery', 'sms', 'staff', 'audit', 'preferences']],
    'manager' => ['manager1', ['branches', 'receipt', 'payments', 'cash', 'delivery', 'preferences']],
    'cashier' => ['cashier1', ['preferences']],
]);

it('keeps cashiers out of the office pages', function () {
    $cashier = demoUser('cashier1');

    $this->actingAs($cashier)->get('/dashboard')->assertRedirect('/pos');
    $this->actingAs($cashier)->get('/products')->assertForbidden();
    $this->actingAs($cashier)->get('/categories')->assertForbidden();
    $this->actingAs($cashier)->get('/sales')->assertForbidden();
    $this->actingAs($cashier)->put('/settings/tax', ['vat_rate' => 0, 'prices_include_vat' => true])->assertForbidden();
    $this->actingAs($cashier)->get('/pos')->assertOk();
});

it('saves the business profile for the signed-in bakery only', function () {
    $this->actingAs(demoUser('owner'))->put('/settings/business', [
        'name' => 'Sweet Crumbs & Co',
        'phone' => '+880 1711-000000',
        'email' => 'hello@example.com',
        'address' => "12 Main Road\nBarishal",
        'bin_number' => '001234567-0101',
        'currency_code' => 'BDT',
        'timezone' => 'Asia/Dhaka',
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('tenants', ['name' => 'Sweet Crumbs & Co']);
    $this->assertDatabaseHas('tenant_settings', ['bin_number' => '001234567-0101']);
    $this->assertDatabaseCount('tenant_settings', 1);
    $this->assertDatabaseHas('tenants', ['name' => 'Other Bakery']);
});

it('stores a logo in the bakery folder, makes a favicon and replaces the old files', function () {
    $owner = demoUser('owner');
    $folder = 'tenants/'.demoTenant()->getKey();

    $this->actingAs($owner)->post('/settings/logo', [
        'logo' => UploadedFile::fake()->image('logo.png', 300, 120),
    ])->assertSessionHasNoErrors();
    $first = Storage::disk('public')->files($folder);
    expect($first)->toHaveCount(2);

    $this->actingAs($owner)->post('/settings/logo', [
        'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 9 9"><path d="M0 0h9v9z" fill="#5b3a29"/></svg>'),
    ])->assertSessionHasNoErrors();
    $second = Storage::disk('public')->files($folder);
    expect($second)->toHaveCount(1)
        ->and($second[0])->toEndWith('.svg')
        ->and(array_intersect($first, $second))->toBe([]);

    $this->actingAs($owner)->get('/settings')
        ->assertInertia(fn ($page) => $page->where('bakery.logo', fn ($url) => str_contains($url, $second[0])));

    $this->actingAs($owner)->delete('/settings/logo')->assertSessionHasNoErrors();
    expect(Storage::disk('public')->files($folder))->toBe([]);
});

it('refuses logos that are unsafe, too big or not pictures', function (Closure $file) {
    $this->actingAs(demoUser('owner'))
        ->post('/settings/logo', ['logo' => $file()])
        ->assertSessionHasErrors('logo');
    expect(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'svg script' => [fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')],
    'svg handler' => [fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>')],
    'svg external link' => [fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><use xlink:href="https://evil.test/a.svg#x"/></svg>')],
    'svg remote style' => [fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><style>path{fill:url( "https://evil.test/x")}</style></svg>')],
    'php as png' => [fn () => UploadedFile::fake()->createWithContent('a.png', '<?php echo 1;')],
    'over 2 MB' => [fn () => UploadedFile::fake()->image('a.png')->size(2100)],
]);

it('lets a manager edit only their own branch and never add one', function () {
    $manager = demoUser('manager1');
    $details = ['name' => 'Barishal Main', 'code' => 'BR01', 'phone' => '01711000000', 'opening_hours' => '8am - 10pm'];

    $this->actingAs($manager)->put('/settings/branches/'.demoBranch('BR01')->getKey(), $details)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('branches', ['code' => 'BR01', 'name' => 'Barishal Main']);
    $this->assertDatabaseHas('branch_settings', ['opening_hours' => '8am - 10pm']);

    $this->actingAs($manager)->put('/settings/branches/'.demoBranch('BR02')->getKey(), [...$details, 'code' => 'BR02'])->assertForbidden();
    $this->actingAs($manager)->post('/settings/branches', [...$details, 'code' => 'BR03'])->assertForbidden();
});

it('cannot reach another bakery branch, even as an owner', function () {
    $this->actingAs(demoUser('owner'))
        ->put('/settings/branches/'.demoBranch('OT01')->getKey(), ['name' => 'Mine now', 'code' => 'OT01'])
        ->assertNotFound();
});

it('keeps the branch code fixed once invoices use it', function () {
    $branch = demoBranch('BR01');
    app(TenantContext::class)->set(demoTenant(), $branch);
    Sale::create([
        'branch_id' => $branch->getKey(), 'uuid' => fake()->uuid(), 'invoice_no' => 'BR01-DV01-000001',
        'subtotal' => '1.00', 'total' => '1.00', 'currency_code' => 'BDT', 'sold_at' => now(),
    ]);

    $this->actingAs(demoUser('owner'))
        ->put("/settings/branches/{$branch->getKey()}", ['name' => 'Barishal', 'code' => 'BR09'])
        ->assertSessionHasErrors('code');
    $this->actingAs(demoUser('owner'))
        ->put('/settings/business', ['name' => 'Sweet Crumbs Bakery', 'currency_code' => 'USD', 'timezone' => 'Asia/Dhaka'])
        ->assertSessionHasErrors('currency_code');
});

it('adds staff who can then sign in to their branch', function () {
    $this->actingAs(demoUser('owner'))->post('/settings/staff', staffPayload())->assertSessionHasNoErrors();
    auth('web')->logout();

    $this->post('/login', [
        'email' => 'new@bakeryos.test', 'password' => 'secret-password',
        'workspace' => 'branch:'.demoBranch('BR01')->getKey(),
    ])->assertRedirect('/pos');
});

it('rejects staff given access to another bakery branch', function () {
    $this->actingAs(demoUser('owner'))
        ->post('/settings/staff', staffPayload(['branch_ids' => [demoBranch('OT01')->getKey()]]))
        ->assertSessionHasErrors('branch_ids.0');
    $this->assertDatabaseMissing('users', ['email' => 'new@bakeryos.test']);
});

it('locks out deactivated staff at sign-in and mid-session', function () {
    $cashier = demoUser('cashier1');
    $this->actingAs(demoUser('owner'))->put("/settings/staff/{$cashier->getKey()}", staffPayload([
        'name' => $cashier->name, 'email' => $cashier->email, 'is_active' => false, 'password' => null,
    ]))->assertSessionHasNoErrors();

    $this->actingAs($cashier)->get('/pos')->assertForbidden();
    $this->actingAs($cashier)->getJson('/api/v1/pos/catalog')->assertForbidden();
    auth('web')->logout();

    $this->post('/login', [
        'email' => $cashier->email, 'password' => 'password',
        'workspace' => 'branch:'.demoBranch('BR01')->getKey(),
    ])->assertSessionHasErrors('workspace');
    $this->assertGuest('web');
});

it('does not let owners remove or demote themselves', function () {
    $owner = demoUser('owner');
    $self = ['name' => $owner->name, 'email' => $owner->email, 'password' => null];

    $this->actingAs($owner)->delete("/settings/staff/{$owner->getKey()}")->assertSessionHasErrors('member');
    $this->actingAs($owner)->put("/settings/staff/{$owner->getKey()}", staffPayload([...$self, 'role' => 'cashier']))->assertSessionHasErrors('role');
    $this->actingAs($owner)->put("/settings/staff/{$owner->getKey()}", staffPayload([...$self, 'role' => 'owner', 'is_active' => false]))->assertSessionHasErrors('role');
    $this->actingAs($owner)->delete('/settings/profile', ['password' => 'password'])->assertForbidden();

    expect($owner->fresh()->isAdminOf(demoTenant()))->toBeTrue();
});

it('only finds staff of the same bakery', function () {
    $stranger = User::factory()->create();
    $stranger->tenants()->attach(Tenant::query()->where('name', 'Other Bakery')->firstOrFail(), ['role' => 'cashier']);

    $this->actingAs(demoUser('owner'))->delete("/settings/staff/{$stranger->getKey()}")->assertNotFound();
    $this->actingAs(demoUser('owner'))->put("/settings/staff/{$stranger->getKey()}", staffPayload())->assertNotFound();
});

it('does not let one bakery take over a login shared with another', function () {
    $shared = User::factory()->create();
    $shared->tenants()->attach(demoTenant(), ['role' => 'cashier']);
    $shared->tenants()->attach(Tenant::query()->where('name', 'Other Bakery')->firstOrFail(), ['role' => 'owner']);

    $this->actingAs(demoUser('owner'))->put("/settings/staff/{$shared->getKey()}", staffPayload([
        'name' => $shared->name, 'email' => $shared->email, 'password' => 'taken-over',
    ]))->assertSessionHasErrors('email');
});

it('requires a wallet number and at least one method', function () {
    $url = '/settings/branches/'.demoBranch('BR01')->getKey().'/payments';
    $wallet = ['enabled' => false, 'number' => null, 'account_type' => 'merchant'];
    $methods = ['cash' => ['enabled' => false], 'card' => ['enabled' => false], 'bkash' => $wallet, 'nagad' => $wallet, 'rocket' => $wallet];

    $this->actingAs(demoUser('manager1'))->put($url, ['methods' => $methods])->assertSessionHasErrors('methods');
    $this->actingAs(demoUser('manager1'))->put($url, ['methods' => [...$methods, 'bkash' => [...$wallet, 'enabled' => true]]])
        ->assertSessionHasErrors('methods.bkash.number');
    $this->actingAs(demoUser('manager1'))->put($url, ['methods' => [...$methods, 'bkash' => [...$wallet, 'enabled' => true, 'number' => '01712345678']]])
        ->assertSessionHasNoErrors();
});

it('saves each person\'s own preferences', function () {
    $this->actingAs(demoUser('cashier1'))->patchJson('/settings/preferences', ['sound_volume' => 10, 'theme' => 'dark'])->assertNoContent();
    $this->actingAs(demoUser('cashier1'))->patchJson('/settings/preferences', ['sound_volume' => 101])->assertUnprocessable();

    expect(demoUser('cashier1')->preferences->sound_volume)->toBe(10)
        ->and(demoUser('cashier1')->preferences->theme)->toBe('dark')
        ->and(demoUser('owner')->preferences->sound_volume)->toBe(40);
});

it('adds VAT on top or takes it out of the price', function (bool $included, int $vat, int $total) {
    $this->actingAs(demoUser('owner'))->put('/settings/tax', ['vat_rate' => '7.5', 'prices_include_vat' => $included])->assertSessionHasNoErrors();
    $product = DB::table('products')->where('sku', 'BRD-001')->value('id');

    openCash(demoUser('cashier1'), demoBranch('BR01'));

    // Milk Bread is 80.00 in this branch: 2 × 80.00 − 10.00 = 150.00.
    $uuid = $this->actingAs(demoUser('cashier1'))->postJson('/api/v1/pos/sales', [
        'items' => [['product_id' => $product, 'quantity' => 2]],
        'discount_paisa' => 1000,
        'cash_tendered_paisa' => 20000,
    ])->assertCreated()
        ->assertJsonPath('vat_paisa', $vat)
        ->assertJsonPath('total_paisa', $total)
        ->assertJsonPath('change_paisa', 20000 - $total)
        ->json('uuid');

    $this->actingAs(demoUser('cashier1'))->getJson("/pos/receipt/{$uuid}")
        ->assertOk()
        ->assertJsonPath('document.title', 'Receipt')
        ->assertJsonFragment([
            'label' => $included ? 'Includes VAT (7.5%)' : 'VAT (7.5%)',
            'value' => '৳ '.number_format($vat / 100, 2),
        ]);
})->with([
    'added' => [false, 1125, 16125],
    'included' => [true, 1047, 15000],
]);

it('takes a wallet payment with its TrxID and refuses a disabled method', function () {
    $cashier = demoUser('cashier1');
    openCash($cashier, demoBranch('BR01'));
    $payload = [
        'items' => [['product_id' => DB::table('products')->where('sku', 'BRD-001')->value('id'), 'quantity' => 1]],
        'payment_method' => 'bkash',
        'payment_reference' => '9HK2ABC123',
    ];

    $this->actingAs($cashier)->postJson('/api/v1/pos/sales', $payload)->assertJsonValidationErrors('payment_method');

    app(TenantContext::class)->set(demoTenant());
    demoBranch('BR01')->settings->fill(['payment_methods' => ['bkash' => ['enabled' => true, 'number' => '01712345678']]])->save();

    $this->actingAs($cashier)->postJson('/api/v1/pos/sales', [...$payload, 'payment_reference' => null])->assertJsonValidationErrors('payment_reference');
    $this->actingAs($cashier)->postJson('/api/v1/pos/sales', $payload)->assertCreated()
        ->assertJsonPath('total_paisa', 8000)
        ->assertJsonPath('change_paisa', 0);
    $this->assertDatabaseHas('payments', ['method' => 'bkash', 'reference' => '9HK2ABC123', 'amount' => 80]);
});
