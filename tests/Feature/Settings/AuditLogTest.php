<?php

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Product;
use App\Services\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

function lastAudit(): AuditLog
{
    app(TenantContext::class)->set(demoTenant());

    return AuditLog::query()->latest('id')->firstOrFail();
}

it('writes nothing while seeding', function () {
    $this->assertDatabaseCount('audit_logs', 0);
});

it('records who signed in and where, but not a refused sign-in', function () {
    $branch = demoBranch('BR01');
    $login = fn (string $password, int $branchId) => $this->post('/login', [
        'email' => 'cashier1@bakeryos.test', 'password' => $password, 'workspace' => "branch:{$branchId}",
    ]);

    $login('wrong', $branch->id);
    $login('password', demoBranch('BR02')->id);
    $this->assertDatabaseCount('audit_logs', 0);

    $login('password', $branch->id)->assertRedirect('/pos');
    expect(lastAudit())
        ->action->toBe(AuditAction::SignedIn)
        ->user_id->toBe(demoUser('cashier1')->id)
        ->branch_id->toBe($branch->id);
});

it('records old and new settings, and only what changed', function () {
    $this->actingAs(demoUser('owner'));
    $this->put('/settings/tax', ['vat_rate' => '5', 'prices_include_vat' => true]);
    expect(lastAudit())->action->toBe(AuditAction::SettingsChanged)
        ->changes->toBe(['vat_rate' => ['old' => '0.00', 'new' => '5.00']]);

    $this->put('/settings/tax', ['vat_rate' => '7.5', 'prices_include_vat' => false]);
    expect(lastAudit()->changes)->toBe([
        'vat_rate' => ['old' => '5.00', 'new' => '7.50'],
        'prices_include_vat' => ['old' => true, 'new' => false],
    ]);

    $count = AuditLog::count();
    $this->put('/settings/tax', ['vat_rate' => '7.50', 'prices_include_vat' => false]);
    lastAudit();
    expect(AuditLog::count())->toBe($count);
});

it('records zones being added and removed, and single payment switches', function () {
    $branch = demoBranch('BR01');
    $this->actingAs(demoUser('manager1'))->post("/settings/branches/{$branch->id}/delivery-zones", ['name' => 'Sadar', 'charge' => '60']);
    expect(lastAudit())->action->toBe(AuditAction::SettingsAdded)
        ->subject->toBe('Delivery zone: Sadar')->branch_id->toBe($branch->id);

    $this->delete("/settings/branches/{$branch->id}/delivery-zones/".DB::table('delivery_zones')->value('id'));
    expect(lastAudit()->action)->toBe(AuditAction::SettingsRemoved);

    $methods = fn (bool $card): array => ['methods' => [
        'cash' => ['enabled' => true], 'card' => ['enabled' => $card],
        ...array_fill_keys(['bkash', 'nagad', 'rocket'], ['enabled' => false, 'number' => null, 'account_type' => 'merchant']),
    ]];
    $this->put("/settings/branches/{$branch->id}/payments", $methods(false))->assertSessionHasNoErrors();
    $this->put("/settings/branches/{$branch->id}/payments", $methods(true))->assertSessionHasNoErrors();
    expect(lastAudit()->changes)->toBe(['payment_methods.card.enabled' => ['old' => false, 'new' => true]]);
});

it('never stores secrets', function () {
    $owner = demoUser('owner');
    $this->actingAs($owner)->put('/settings/sms', [
        'is_enabled' => true, 'driver' => 'bulksmsbd', 'sender_id' => 'SHOP', 'language' => 'en', 'owner_phone' => '',
        'summary_time' => '21:00', 'credentials' => ['api_key' => 'live-key-9876543210'],
    ])->assertSessionHasNoErrors();
    expect(lastAudit()->changes)->toHaveKey('credentials', null);

    $this->put('/settings/branches/'.demoBranch('BR01')->id.'/delivery-partners/redx', [
        'is_enabled' => true, 'credentials' => ['access_token' => 'redx-token-123456'],
    ])->assertSessionHasNoErrors();
    $this->put('/settings/approval-pin', ['current_password' => 'password', 'pin' => '482915', 'pin_confirmation' => '482915'])->assertSessionHasNoErrors();
    $this->put('/settings/password', ['current_password' => 'password', 'password' => 'brand-new-secret', 'password_confirmation' => 'brand-new-secret'])->assertSessionHasNoErrors();

    $log = (string) json_encode(DB::table('audit_logs')->get());
    expect($log)->toContain('password_changed')->toContain('pin_changed');

    foreach (['live-key', 'redx-token', '482915', 'brand-new-secret', '$2y$', 'eyJpdiI'] as $secret) {
        expect($log)->not->toContain($secret);
    }
});

it('records staff, price and cash changes', function () {
    $this->actingAs(demoUser('owner'));
    $cashier = demoUser('cashier1');
    $this->put("/settings/staff/{$cashier->id}", [
        'name' => $cashier->name, 'email' => $cashier->email, 'role' => 'manager',
        'branch_ids' => [demoBranch('BR01')->id, demoBranch('BR02')->id], 'is_active' => true, 'password' => 'another-secret',
    ])->assertSessionHasNoErrors();
    expect(lastAudit())->action->toBe(AuditAction::StaffChanged)->changes->toBe([
        'role' => ['old' => 'cashier', 'new' => 'manager'],
        'branches' => ['old' => 'Barishal Sadar', 'new' => 'Barishal Sadar, Dhaka Dhanmondi'],
        'password' => null,
    ]);

    $product = Product::query()->where('name', 'Milk Bread')->firstOrFail();
    $save = fn (string $price) => $this->withSession(['all_branches' => true])->put("/products/{$product->id}", [
        'category_id' => $product->category_id, 'sku' => $product->sku, 'name' => $product->name, 'image_url' => null, 'is_active' => true,
        'prices' => [demoBranch('BR01')->id => $price, demoBranch('BR02')->id => '85'],
    ])->assertSessionHasNoErrors();
    $save('95');
    $save('95.00');
    expect(lastAudit())->action->toBe(AuditAction::PriceChanged)->subject->toBe('Milk Bread')
        ->changes->toBe(['price' => ['old' => '80.00', 'new' => '95.00']])
        ->and(AuditLog::query()->where('action', AuditAction::PriceChanged)->count())->toBe(1);

    $manager = demoUser('manager1');
    $branch = demoBranch('BR01');
    $this->actingAs($manager);
    $shift = openCash($manager, $branch, 50000);
    $this->postJson('/api/v1/pos/shift/movements', ['type' => 'cash_out', 'amount_paisa' => 20000, 'reason' => 'Gas bill'])->assertCreated();
    $this->postJson("/cash-shifts/{$shift->id}/close", ['counted_cash_paisa' => 29000, 'notes' => 'Lost'])->assertOk();
    lastAudit();
    expect(AuditLog::query()->where('user_id', $manager->id)->orderBy('id')->pluck('action')->all())
        ->toBe([AuditAction::ShiftOpened, AuditAction::CashOut, AuditAction::ShiftClosed]);
});

it('lets the owner filter the log and read it in Bangla', function () {
    $owner = demoUser('owner');
    $this->actingAs($owner)->put('/settings/tax', ['vat_rate' => '5', 'prices_include_vat' => false]);
    $this->actingAs(demoUser('manager1'))->put('/settings/branches/'.demoBranch('BR01')->id.'/cash-limit', ['cash_out_limit' => '2500']);
    $owner->preferences->fill(['locale' => 'bn'])->save();
    $this->actingAs($owner);

    $count = fn (string $query): int => $this->get("/settings?tab=audit{$query}")->assertOk()->inertiaProps('data.logs.total');
    expect($count(''))->toBe(2)
        ->and($count('&group=cash'))->toBe(0)
        ->and($count('&group=settings&user='.$owner->id))->toBe(1)
        ->and($count('&branch='.demoBranch('BR01')->id))->toBe(1)
        ->and($count('&from=2000-01-01&to=2000-01-02'))->toBe(0);

    $this->get('/settings?tab=audit')->assertInertia(fn ($page) => $page
        ->where('data.logs.data.0.changes.0.new', '৳ 2,500.00')
        ->where('data.logs.data.1.changes.1.new', 'না'));
});

it('keeps the log to the owner, the bakery, and unchangeable', function () {
    $this->actingAs(demoUser('owner'))->put('/settings/tax', ['vat_rate' => '5', 'prices_include_vat' => true]);
    $log = lastAudit();
    expect(fn () => $log->update(['user_name' => 'Someone else']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);

    app(TenantContext::class)->set(demoBranch('OT01')->tenant);
    expect(AuditLog::count())->toBe(0);

    $this->actingAs(demoUser('manager1'))->get('/settings?tab=audit')->assertForbidden();
    $this->actingAs(demoUser('cashier1'))->get('/settings?tab=audit')->assertForbidden();
});
