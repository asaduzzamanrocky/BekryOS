<?php

use App\Models\AccountingAccount;
use App\Models\AccountingEntry;
use App\Models\AccountingTransaction;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('serves each accounting page with its own Inertia component for Owners', function () {
    $this->actingAs(demoUser('owner'));

    $pages = [
        '/accounts/list' => 'accounts/list',
        '/accounts/expenses' => 'accounts/expenses',
        '/accounts/income' => 'accounts/income',
        '/accounts/transfers' => 'accounts/transfers',
        '/accounts/day-book' => 'accounts/day-book',
        '/accounts/books' => 'accounts/books',
        '/accounts/reports' => 'accounts/reports',
    ];

    foreach ($pages as $url => $component) {
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->component($component));
    }
});

it('denies Cashiers access to every accounting page', function () {
    $this->actingAs(demoUser('cashier1'));

    foreach ([
        '/accounts/list',
        '/accounts/expenses',
        '/accounts/income',
        '/accounts/transfers',
        '/accounts/day-book',
        '/accounts/books',
        '/accounts/reports',
    ] as $url) {
        $this->get($url)->assertForbidden();
    }
});

it('posts expenses, income, and transfers as balanced entries and reverses without changing the source', function () {
    $owner = demoUser('owner');
    $branch = demoBranch('BR01');
    $cash = AccountingAccount::where('branch_id', $branch->id)->where('code', '1000')->firstOrFail();
    $bank = AccountingAccount::where('branch_id', $branch->id)->where('code', '1010')->firstOrFail();
    $this->actingAs($owner);

    $this->post('/accounts/expense', [
        'amount' => '125.40', 'category' => 'Supplies', 'account_id' => $cash->id,
        'description' => 'Flour purchase', 'occurred_on' => '2026-01-15', 'note' => 'Invoice 1',
    ])->assertSessionHasNoErrors();
    $this->post('/accounts/income', [
        'amount' => '200.00', 'category' => 'Other', 'account_id' => $cash->id,
        'description' => 'Miscellaneous income', 'occurred_on' => '2026-01-15',
    ])->assertSessionHasNoErrors();
    $this->post('/accounts/transfer', [
        'amount' => '50.00', 'from_account_id' => $cash->id, 'to_account_id' => $bank->id,
        'description' => 'Till to bank', 'occurred_on' => '2026-01-15',
    ])->assertSessionHasNoErrors();

    expect(AccountingTransaction::count())->toBe(3);
    $unbalanced = DB::table('accounting_lines')
        ->join('accounting_entries', 'accounting_entries.id', '=', 'accounting_lines.entry_id')
        ->select('accounting_entries.id')
        ->groupBy('accounting_entries.id')
        ->havingRaw('SUM(accounting_lines.debit) <> SUM(accounting_lines.credit)')
        ->count();
    expect($unbalanced)->toBe(0);

    $transaction = AccountingTransaction::where('kind', 'expense')->firstOrFail();
    $entryId = $transaction->entry_id;
    $originalDescription = AccountingEntry::findOrFail($entryId)->description;
    $this->post("/accounts/transactions/{$transaction->id}/reverse")->assertSessionHasNoErrors();

    $transaction->refresh();
    expect($transaction->reversal_entry_id)->not->toBeNull()
        ->and(AccountingEntry::findOrFail($entryId)->description)->toBe($originalDescription)
        ->and(AccountingEntry::where('reversal_of_id', $entryId)->count())->toBe(1);
});

it('does not expose another tenant account through the chart account actions', function () {
    $foreignBranch = demoBranch('OT01');
    $foreignAccount = AccountingAccount::query()
        ->where('tenant_id', $foreignBranch->tenant_id)
        ->where('branch_id', $foreignBranch->id)
        ->firstOrFail();

    $this->actingAs(demoUser('owner'))
        ->post("/accounts/list/{$foreignAccount->id}/deactivate")
        ->assertNotFound();

    expect($foreignAccount->fresh()->is_active)->toBeTrue();
});

it('exports date-ranged income, expense, and net totals in CSV', function () {
    $branch = demoBranch('BR01');
    $cash = AccountingAccount::where('branch_id', $branch->id)->where('code', '1000')->firstOrFail();
    $this->actingAs(demoUser('owner'));
    $this->post('/accounts/income', [
        'amount' => '200.00', 'category' => 'Other', 'account_id' => $cash->id,
        'description' => 'Other income', 'occurred_on' => '2026-01-15',
    ])->assertSessionHasNoErrors();
    $this->post('/accounts/expense', [
        'amount' => '125.40', 'category' => 'Supplies', 'account_id' => $cash->id,
        'description' => 'Supplies', 'occurred_on' => '2026-01-15',
    ])->assertSessionHasNoErrors();

    $response = $this->get('/accounts/reports/export?from=2026-01-15&to=2026-01-15')->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toContain('Summary,Income,,,200.00')
        ->toContain('Summary,Expenses,,,125.40')
        ->toContain('Summary,Net,,,74.60');
});
