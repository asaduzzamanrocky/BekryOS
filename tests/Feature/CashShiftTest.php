<?php

use App\Models\Branch;
use App\Models\CashMovement;
use App\Models\CashShift;
use App\Models\Sale;
use App\Services\ShiftTotals;
use App\Services\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

/** Two loaves of Milk Bread at 80.00 each. */
function sell(string $user, array $payment = ['cash_tendered_paisa' => 20000]): TestResponse
{
    return test()->actingAs(demoUser($user))->postJson('/api/v1/pos/sales', [
        'items' => [['product_id' => DB::table('products')->where('sku', 'BRD-001')->value('id'), 'quantity' => 2]],
        ...$payment,
    ]);
}

function move(string $user, string $type, int $paisa, array $extra = []): TestResponse
{
    return test()->actingAs(demoUser($user))->postJson('/api/v1/pos/shift/movements', [
        'type' => $type, 'amount_paisa' => $paisa, 'reason' => 'Flour', ...$extra,
    ]);
}

function setPin(string $user, string $pin): TestResponse
{
    return test()->actingAs(demoUser($user))->put('/settings/approval-pin', [
        'current_password' => 'password', 'pin' => $pin, 'pin_confirmation' => $pin,
    ]);
}

it('refuses to sell until the cashier opens cash', function () {
    sell('cashier1')->assertJsonValidationErrors('shift');
    expect(DB::table('sales')->count())->toBe(0);

    $register = demoBranch('BR01')->registers()->value('id');
    $this->actingAs(demoUser('cashier1'))
        ->postJson('/api/v1/pos/shift', ['register_id' => $register, 'opening_cash_paisa' => 50000])
        ->assertCreated();

    sell('cashier1')->assertCreated();
    expect(DB::table('sales')->value('shift_id'))->toBe(DB::table('cash_shifts')->value('id'));
});

it('does not let someone sell on another person’s shift', function () {
    openCash(demoUser('cashier1'), demoBranch('BR01'));

    sell('manager1')->assertJsonValidationErrors('shift');
});

it('works out the expected cash and the difference', function () {
    $branch = demoBranch('BR01');
    $shift = openCash(demoUser('cashier1'), $branch, 100000);
    $cardMethodId = DB::table('payment_methods')->where('tenant_id', $branch->tenant_id)->where('code', 'card')->value('id');
    DB::table('branch_payment_methods')->where('branch_id', $branch->id)->where('payment_method_id', $cardMethodId)->update(['is_active' => true]);

    sell('cashier1')->assertCreated();
    sell('cashier1', ['payment_method' => 'card'])->assertCreated();
    move('cashier1', 'cash_in', 5000)->assertCreated();
    move('cashier1', 'cash_out', 2550)->assertCreated();

    // Refunds have no screen yet, but the sum must already respect them.
    app(TenantContext::class)->set(demoTenant(), $branch);
    $shift->movements()->create([
        'branch_id' => $branch->id, 'type' => 'refund', 'amount' => '10.00', 'created_by' => demoUser('cashier1')->id,
    ]);

    // 1000.00 + 160.00 cash sale + 50.00 − 25.50 − 10.00. The card sale never reaches the drawer.
    expect(app(ShiftTotals::class)->expectedCash($shift))->toBe(117450);

    $this->actingAs(demoUser('cashier1'))
        ->postJson("/cash-shifts/{$shift->id}/close", ['counted_cash_paisa' => 117000])
        ->assertJsonValidationErrors('notes');
    $this->actingAs(demoUser('cashier1'))
        ->postJson("/cash-shifts/{$shift->id}/close", ['counted_cash_paisa' => 117000, 'notes' => 'Wrong change'])
        ->assertOk()
        ->assertJsonPath('difference_paisa', -450);

    $this->assertDatabaseHas('cash_shifts', [
        'id' => $shift->id, 'status' => 'closed', 'expected_cash' => 1174.5, 'counted_cash' => 1170, 'difference' => -4.5,
    ]);
    expect(DB::table('accounting_entries')->whereIn('source_type', ['cash_movement', 'shift_close'])->count())->toBe(3);
    $unbalanced = DB::table('accounting_lines')
        ->join('accounting_entries', 'accounting_entries.id', '=', 'accounting_lines.entry_id')
        ->select('accounting_entries.id')
        ->groupBy('accounting_entries.id')
        ->havingRaw('SUM(accounting_lines.debit) <> SUM(accounting_lines.credit)')
        ->count();
    expect($unbalanced)->toBe(0);

    sell('cashier1')->assertJsonValidationErrors('shift');

    $this->actingAs(demoUser('cashier1'))->getJson("/cash-shifts/{$shift->id}/report")
        ->assertOk()
        ->assertJsonPath('document.title', 'Z-report')
        ->assertJsonPath('paper.width', 80)
        ->assertJsonFragment(['label' => 'Cashier', 'value' => 'Shop 1 Cashier'])
        ->assertJsonFragment(['label' => 'Difference', 'value' => '−৳ 4.50']);
});

it('allows one open shift per register and per person', function () {
    $branch = demoBranch('BR01');
    openCash(demoUser('cashier1'), $branch);
    $first = $branch->registers()->value('id');
    $second = $branch->registers()->create(['name' => 'Register 2'])->id;

    $this->actingAs(demoUser('manager1'))
        ->postJson('/api/v1/pos/shift', ['register_id' => $first, 'opening_cash_paisa' => 0])
        ->assertJsonValidationErrors('register_id');
    $this->actingAs(demoUser('cashier1'))
        ->postJson('/api/v1/pos/shift', ['register_id' => $second, 'opening_cash_paisa' => 0])
        ->assertJsonValidationErrors('register_id');
    $this->actingAs(demoUser('manager1'))
        ->postJson('/api/v1/pos/shift', ['register_id' => $second, 'opening_cash_paisa' => 0])
        ->assertCreated();

    // The database refuses it as well, whatever the code does.
    $row = (array) DB::table('cash_shifts')->first();
    unset($row['id']);
    expect(fn () => DB::table('cash_shifts')->insert($row))->toThrow(UniqueConstraintViolationException::class);
});

it('only opens registers of the active branch', function () {
    foreach (['BR02', 'OT01'] as $code) {
        $register = DB::table('cash_registers')->where('branch_id', demoBranch($code)->id)->value('id');

        $this->actingAs(demoUser('cashier1'))
            ->postJson('/api/v1/pos/shift', ['register_id' => $register, 'opening_cash_paisa' => 0])
            ->assertJsonValidationErrors('register_id');
    }

    expect(DB::table('cash_shifts')->count())->toBe(0);
});

it('keeps shifts of other people, branches and bakeries out of reach', function () {
    $shift = openCash(demoUser('cashier1'), demoBranch('BR01'));
    $body = ['counted_cash_paisa' => 0];

    foreach (['cashier2', 'manager2'] as $outsider) {
        $this->actingAs(demoUser($outsider))->postJson("/cash-shifts/{$shift->id}/close", $body)->assertForbidden();
        $this->actingAs(demoUser($outsider))->getJson("/cash-shifts/{$shift->id}")->assertForbidden();
        $this->actingAs(demoUser($outsider))->get("/cash-shifts/{$shift->id}/report")->assertForbidden();
    }

    // Same branch, but a cashier sees only their own shift.
    $colleague = demoUser('cashier2');
    $colleague->branches()->attach(demoBranch('BR01')->id, ['tenant_id' => demoTenant()->id]);
    $this->actingAs($colleague)->getJson("/cash-shifts/{$shift->id}")->assertForbidden();

    // Another bakery's shift does not even exist for this owner.
    app(TenantContext::class)->set(demoBranch('OT01')->tenant, demoBranch('OT01'));
    $foreign = openCash(demoUser('owner'), demoBranch('OT01'));
    $this->actingAs(demoUser('owner'))->getJson("/cash-shifts/{$foreign->id}")->assertNotFound();

    $this->actingAs(demoUser('cashier1'))->get('/cash-shifts')->assertForbidden();
    $this->actingAs(demoUser('manager1'))->postJson("/cash-shifts/{$shift->id}/close", $body)->assertOk();
});

it('never changes or deletes cash records', function () {
    $shift = openCash(demoUser('cashier1'), demoBranch('BR01'), 1000);
    $movement = CashMovement::query()->firstOrFail();

    expect(fn () => $movement->update(['amount' => '999.00']))->toThrow(LogicException::class)
        ->and(fn () => $movement->delete())->toThrow(LogicException::class)
        ->and(fn () => $shift->delete())->toThrow(LogicException::class);

    $this->actingAs(demoUser('cashier1'))
        ->postJson("/cash-shifts/{$shift->id}/close", ['counted_cash_paisa' => 1000])->assertOk();
    $this->actingAs(demoUser('cashier1'))
        ->postJson("/cash-shifts/{$shift->id}/close", ['counted_cash_paisa' => 5])->assertJsonValidationErrors('shift');

    app(TenantContext::class)->set(demoTenant(), demoBranch('BR01'));
    expect(fn () => CashShift::query()->firstOrFail()->update(['counted_cash' => '5.00']))->toThrow(LogicException::class)
        ->and(DB::table('cash_movements')->value('amount'))->toEqual(10);
});

it('needs a manager’s PIN for a large cash out', function () {
    openCash(demoUser('cashier1'), demoBranch('BR01'), 500000);

    move('cashier1', 'cash_out', 100000)->assertCreated();
    move('cashier1', 'cash_out', 100001)->assertJsonValidationErrors('pin');

    setPin('manager1', '4321')->assertSessionHasNoErrors();
    setPin('manager2', '4321')->assertSessionHasNoErrors();
    expect(DB::table('tenant_users')->where('user_id', demoUser('manager1')->id)->value('approval_pin'))->not->toContain('4321');

    $by = fn (string $manager, string $pin): array => ['approver_id' => demoUser($manager)->id, 'pin' => $pin];
    move('cashier1', 'cash_out', 100001, $by('manager1', '0000'))->assertJsonValidationErrors('pin');
    // Correct PIN, but this manager runs another branch.
    move('cashier1', 'cash_out', 100001, $by('manager2', '4321'))->assertJsonValidationErrors('pin');
    move('cashier1', 'cash_out', 100001, $by('manager1', '4321'))->assertCreated();

    $this->assertDatabaseHas('cash_movements', ['amount' => 1000.01, 'approved_by' => demoUser('manager1')->id]);
});

it('locks the PIN after repeated wrong guesses', function () {
    openCash(demoUser('cashier1'), demoBranch('BR01'), 500000);
    setPin('manager1', '4321');
    $manager = demoUser('manager1')->id;

    foreach (range(1, 5) as $guess) {
        move('cashier1', 'cash_out', 200000, ['approver_id' => $manager, 'pin' => "000{$guess}"])->assertJsonValidationErrors('pin');
    }

    move('cashier1', 'cash_out', 200000, ['approver_id' => $manager, 'pin' => '4321'])->assertJsonValidationErrors('pin');
});

it('never sends the PIN hash to the browser', function () {
    setPin('manager1', '4321');
    $hash = DB::table('tenant_users')->where('user_id', demoUser('manager1')->id)->value('approval_pin');

    $this->actingAs(demoUser('cashier1'))->getJson('/api/v1/pos/shift')->assertOk()
        ->assertJsonPath('approvers.0.name', 'Shop 1 Manager')
        ->assertDontSee($hash, false);

    foreach (['/settings?tab=preferences', '/settings?tab=cash'] as $page) {
        $this->actingAs(demoUser('manager1'))->get($page)->assertOk()->assertDontSee('approval_pin":"', false);
    }

    $this->actingAs(demoUser('cashier1'))->put('/settings/approval-pin', [])->assertForbidden();
});

it('does not take out more than there is', function () {
    openCash(demoUser('cashier1'), demoBranch('BR01'), 1000);

    move('cashier1', 'cash_out', 1001)->assertJsonValidationErrors('amount_paisa');
});

it('lets a manager approve a difference, but not their own', function () {
    $branch = demoBranch('BR01');
    $shift = openCash(demoUser('cashier1'), $branch, 1000);
    $this->actingAs(demoUser('cashier1'))->postJson("/cash-shifts/{$shift->id}/approve")->assertForbidden();
    $this->actingAs(demoUser('manager1'))->postJson("/cash-shifts/{$shift->id}/approve")->assertJsonValidationErrors('shift');
    $this->actingAs(demoUser('cashier1'))
        ->postJson("/cash-shifts/{$shift->id}/close", ['counted_cash_paisa' => 900, 'notes' => 'Lost'])->assertOk();

    $this->actingAs(demoUser('manager2'))->postJson("/cash-shifts/{$shift->id}/approve")->assertForbidden();
    $this->actingAs(demoUser('manager1'))->postJson("/cash-shifts/{$shift->id}/approve")->assertNoContent();
    $this->assertDatabaseHas('cash_shifts', ['id' => $shift->id, 'approved_by' => demoUser('manager1')->id]);

    $own = openCash(demoUser('manager1'), $branch, 1000);
    $this->actingAs(demoUser('manager1'))
        ->postJson("/cash-shifts/{$own->id}/close", ['counted_cash_paisa' => 0, 'notes' => 'Lost'])->assertOk();
    $this->actingAs(demoUser('manager1'))->postJson("/cash-shifts/{$own->id}/approve")->assertForbidden();
    $this->actingAs(demoUser('owner'))->postJson("/cash-shifts/{$own->id}/approve")->assertNoContent();
});

it('lists shifts of the branches in view and filters them', function () {
    openCash(demoUser('cashier1'), demoBranch('BR01'));
    openCash(demoUser('cashier2'), demoBranch('BR02'));
    $rows = fn (int $count) => fn (AssertableInertia $page) => $page
        ->component('cash-shifts/index')
        ->has('shifts.data', $count);

    $this->actingAs(demoUser('manager1'))->get('/cash-shifts')->assertInertia($rows(1));
    $this->actingAs(demoUser('manager1'))
        ->get('/cash-shifts?branch='.demoBranch('BR02')->id)->assertInertia($rows(0));

    $owner = $this->actingAs(demoUser('owner'))->withSession(['all_branches' => true]);
    $owner->get('/cash-shifts')->assertInertia($rows(2));
    $owner->get('/cash-shifts?cashier='.demoUser('cashier2')->id)->assertInertia($rows(1));
    $owner->get('/cash-shifts?status=closed')->assertInertia($rows(0));
    $owner->get('/cash-shifts?to=2020-01-01')->assertInertia($rows(0));
});

it('manages registers only in your own branches', function () {
    [$own, $other] = [demoBranch('BR01'), demoBranch('BR02')];
    $manager = demoUser('manager1');
    $register = DB::table('cash_registers')->where('branch_id', $own->id)->min('id');

    $this->actingAs($manager)->post("/settings/branches/{$own->id}/registers", ['name' => 'Front', 'is_active' => true])->assertSessionHasNoErrors();
    $this->actingAs($manager)->post("/settings/branches/{$own->id}/registers", ['name' => 'Front', 'is_active' => true])->assertSessionHasErrors('name');
    $this->actingAs($manager)->post("/settings/branches/{$other->id}/registers", ['name' => 'Front', 'is_active' => true])->assertForbidden();
    $this->actingAs($manager)->put("/settings/branches/{$other->id}/cash-limit", ['cash_out_limit' => '5'])->assertForbidden();
    $this->actingAs($manager)->put("/settings/branches/{$own->id}/cash-limit", ['cash_out_limit' => '250.50'])->assertSessionHasNoErrors();

    // A register of another branch cannot be reached through your own.
    $foreign = DB::table('cash_registers')->where('branch_id', $other->id)->value('id');
    $this->actingAs($manager)->put("/settings/branches/{$own->id}/registers/{$foreign}", ['name' => 'X', 'is_active' => true])->assertNotFound();

    openCash(demoUser('cashier1'), $own);
    $this->actingAs($manager)->put("/settings/branches/{$own->id}/registers/{$register}", ['name' => 'Till', 'is_active' => false])
        ->assertSessionHasErrors('is_active');
    $this->assertDatabaseHas('branch_settings', ['branch_id' => $own->id, 'cash_out_limit' => 250.5]);
});

it('gives every new branch a register', function () {
    app(TenantContext::class)->set(demoTenant());
    $branch = Branch::create(['code' => 'NEW', 'name' => 'New shop', 'timezone' => 'Asia/Dhaka']);

    expect($branch->registers()->count())->toBe(1)
        ->and(Sale::query()->count())->toBe(0);
});
