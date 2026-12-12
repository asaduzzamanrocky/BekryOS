<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\AccountingEntry;
use App\Models\AccountingLine;
use App\Models\AccountingTransaction;
use App\Services\Accounting;
use App\Services\AccountResolver;
use App\Services\TenantContext;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountsController extends Controller
{
    public function index(TenantContext $context): Response
    {
        $tenant = $context->tenantOrFail();
        $branchIds = $context->branchIds();
        $accounts = $this->accountsQuery($tenant->id, $branchIds)->where('is_active', true)->orderBy('code')->get();
        $balances = AccountingLine::query()
            ->select('accounting_lines.account_id')
            ->selectRaw('SUM(accounting_lines.debit) AS debits, SUM(accounting_lines.credit) AS credits')
            ->join('accounting_entries', 'accounting_entries.id', '=', 'accounting_lines.entry_id')
            ->where('accounting_entries.tenant_id', $tenant->id)
            ->whereIn('accounting_entries.branch_id', $branchIds)
            ->groupBy('accounting_lines.account_id')
            ->get()
            ->keyBy('account_id');

        return Inertia::render('accounts/index', [
            'accounts' => $accounts->map(fn (AccountingAccount $account): array => [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'balance_paisa' => $this->normalBalancePaisa(
                    $account,
                    $balances->get($account->id)?->debits ?? 0,
                    $balances->get($account->id)?->credits ?? 0,
                ),
            ])->values(),
            'entries' => $this->recentEntries($tenant->id, $branchIds),
        ]);
    }

    public function accountList(Request $request, TenantContext $context): Response
    {
        $tenant = $context->tenantOrFail();
        $branchIds = $context->branchIds();
        $accounts = $this->accountsQuery($tenant->id, $branchIds)
            ->when($request->filled('search'), fn (Builder $query) => $query->where(
                fn (Builder $q) => $q->where('name', 'like', '%'.$request->string('search').'%')
                    ->orWhere('code', 'like', '%'.$request->string('search').'%'),
            ))
            ->when($request->filled('type'), fn (Builder $query) => $query->where('type', $request->string('type')))
            ->orderBy('code')
            ->paginate(25)
            ->withQueryString();
        $balances = AccountingLine::query()
            ->select('accounting_lines.account_id')
            ->selectRaw('SUM(accounting_lines.debit) AS debits, SUM(accounting_lines.credit) AS credits')
            ->join('accounting_entries', 'accounting_entries.id', '=', 'accounting_lines.entry_id')
            ->where('accounting_entries.tenant_id', $tenant->id)
            ->whereIn('accounting_entries.branch_id', $branchIds)
            ->whereIn('accounting_lines.account_id', $accounts->getCollection()->pluck('id'))
            ->groupBy('accounting_lines.account_id')
            ->get()
            ->keyBy('account_id');
        $accounts->getCollection()->transform(function (AccountingAccount $account) use ($balances): array {
            $account->setAttribute('balance_paisa', $this->normalBalancePaisa(
                $account,
                $balances->get($account->id)?->debits ?? 0,
                $balances->get($account->id)?->credits ?? 0,
            ));

            return $account->toArray();
        });

        return Inertia::render('accounts/list', [
            'accounts' => $accounts,
            'filters' => $request->only(['search', 'type']),
        ]);
    }

    public function expenses(Request $request, TenantContext $context): Response
    {
        return $this->transactionPage($request, $context, 'expense');
    }

    public function income(Request $request, TenantContext $context): Response
    {
        return $this->transactionPage($request, $context, 'income');
    }

    public function transfers(Request $request, TenantContext $context): Response
    {
        return $this->transactionPage($request, $context, 'transfer');
    }

    public function dayBook(Request $request, TenantContext $context): Response
    {
        $entries = $this->entryQuery($context)
            ->when($request->filled('from'), fn (Builder $query) => $query->whereDate('posted_at', '>=', $request->string('from')))
            ->when($request->filled('to'), fn (Builder $query) => $query->whereDate('posted_at', '<=', $request->string('to')))
            ->with('lines.account')
            ->latest('posted_at')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('accounts/day-book', [
            'entries' => $entries,
            'filters' => $request->only(['from', 'to']),
        ]);
    }

    public function books(Request $request, TenantContext $context): Response
    {
        $tenant = $context->tenantOrFail();
        $branchIds = $context->branchIds();
        $accounts = $this->accountsQuery($tenant->id, $branchIds)
            ->where('is_cash', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);
        $accountId = $request->integer('account');
        $account = $accounts->firstWhere('id', $accountId) ?? $accounts->first();
        $lines = AccountingLine::query()
            ->join('accounting_entries', 'accounting_entries.id', '=', 'accounting_lines.entry_id')
            ->where('accounting_entries.tenant_id', $tenant->id)
            ->whereIn('accounting_entries.branch_id', $branchIds)
            ->when($account, fn (Builder $query) => $query->where('accounting_lines.account_id', $account->id))
            ->with('entry')
            ->select('accounting_lines.*')
            ->orderBy('accounting_entries.posted_at')
            ->orderBy('accounting_lines.id')
            ->get();
        $running = 0;
        $ledger = $lines->map(function (AccountingLine $line) use (&$running): array {
            $debit = Money::toPaisa((string) $line->debit);
            $credit = Money::toPaisa((string) $line->credit);
            $running += $debit - $credit;

            return [
                'id' => $line->id,
                'entry_no' => $line->entry->entry_no,
                'description' => $line->entry->description,
                'posted_at' => $line->entry->posted_at->toIso8601String(),
                'debit_paisa' => $debit,
                'credit_paisa' => $credit,
                'balance_paisa' => $running,
            ];
        });

        return Inertia::render('accounts/books', [
            'accounts' => $accounts,
            'selectedAccountId' => $account?->id,
            'ledger' => $ledger->take(-25)->values(),
        ]);
    }

    public function reports(Request $request, TenantContext $context): Response
    {
        $from = $request->date('from')?->startOfDay() ?? now($context->timezone())->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now($context->timezone())->endOfDay();
        $branchIds = $context->branchIds();
        $tenantId = $context->tenantOrFail()->id;
        $entries = AccountingEntry::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('branch_id', $branchIds)
            ->whereBetween('posted_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->with('lines.account')
            ->get();
        $income = 0;
        $expense = 0;
        foreach ($entries as $entry) {
            foreach ($entry->lines as $line) {
                if ($line->account->type === 'Income') {
                    $income += Money::toPaisa((string) $line->credit) - Money::toPaisa((string) $line->debit);
                } elseif ($line->account->type === 'Expense') {
                    $expense += Money::toPaisa((string) $line->debit) - Money::toPaisa((string) $line->credit);
                }
            }
        }
        $transactions = AccountingTransaction::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('branch_id', $branchIds)
            ->where('kind', 'expense')
            ->whereBetween('occurred_on', [$from->toDateString(), $to->toDateString()])
            ->get();
        $dailySummary = DB::table('sales')
            ->where('tenant_id', $tenantId)
            ->whereIn('branch_id', $branchIds)
            ->whereBetween('sold_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->get(['sold_at', 'total'])
            ->groupBy(fn ($sale): string => CarbonImmutable::parse($sale->sold_at)->setTimezone($context->timezone())->toDateString())
            ->map(fn ($sales, $date): array => [
                'date' => $date,
                'sales_paisa' => $sales->sum(fn ($sale): int => Money::toPaisa((string) $sale->total)),
            ])->values();
        $dailyExpenses = AccountingTransaction::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('branch_id', $branchIds)
            ->where('kind', 'expense')
            ->whereBetween('occurred_on', [$from->toDateString(), $to->toDateString()])
            ->get(['occurred_on', 'amount'])
            ->groupBy(fn (AccountingTransaction $row): string => $row->occurred_on->toDateString());
        $dailySummary = $dailySummary->map(function (array $day) use ($dailyExpenses): array {
            $day['expenses_paisa'] = $dailyExpenses->get($day['date'], collect())
                ->sum(fn (AccountingTransaction $row): int => Money::toPaisa($row->amount));
            $day['net_paisa'] = $day['sales_paisa'] - $day['expenses_paisa'];

            return $day;
        });

        return Inertia::render('accounts/reports', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'income_paisa' => $income,
            'expense_paisa' => $expense,
            'net_paisa' => $income - $expense,
            'daily_summary' => $dailySummary,
            'transactions' => $transactions->groupBy('category')->map(fn ($rows, $category): array => [
                'category' => $category ?? __('Uncategorised'),
                'amount_paisa' => $rows->sum(fn (AccountingTransaction $row): int => Money::toPaisa($row->amount)),
            ])->values(),
            'payment_methods' => DB::table('payments')
                ->join('sales', 'sales.id', '=', 'payments.sale_id')
                ->where('sales.tenant_id', $tenantId)
                ->whereIn('sales.branch_id', $branchIds)
                ->whereBetween('sales.sold_at', [$from->copy()->utc(), $to->copy()->utc()])
                ->select('payments.method')
                ->selectRaw('SUM(payments.amount) AS amount')
                ->groupBy('payments.method')
                ->get()
                ->map(fn ($row): array => ['method' => $row->method, 'amount_paisa' => Money::toPaisa((string) $row->amount)]),
            'sales_by_product' => DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->where('sales.tenant_id', $tenantId)
                ->whereIn('sales.branch_id', $branchIds)
                ->whereBetween('sales.sold_at', [$from->copy()->utc(), $to->copy()->utc()])
                ->select('sale_items.product_name')
                ->selectRaw('SUM(sale_items.quantity) AS quantity, SUM(sale_items.line_total) AS amount')
                ->groupBy('sale_items.product_name')
                ->orderByDesc('amount')
                ->limit(25)
                ->get()
                ->map(fn ($row): array => ['name' => $row->product_name, 'quantity' => (float) $row->quantity, 'amount_paisa' => Money::toPaisa((string) $row->amount)]),
        ]);
    }

    public function exportReports(Request $request, TenantContext $context): StreamedResponse
    {
        $from = $request->date('from')?->toDateString() ?? now($context->timezone())->startOfMonth()->toDateString();
        $to = $request->date('to')?->toDateString() ?? now($context->timezone())->toDateString();
        $rows = AccountingTransaction::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->whereIn('branch_id', $context->branchIds())
            ->whereBetween('occurred_on', [$from, $to])
            ->orderBy('occurred_on')
            ->get();
        $entries = AccountingEntry::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->whereIn('branch_id', $context->branchIds())
            ->whereBetween('posted_at', [
                CarbonImmutable::parse($from, $context->timezone())->startOfDay()->utc(),
                CarbonImmutable::parse($to, $context->timezone())->endOfDay()->utc(),
            ])
            ->with('lines.account')
            ->get();
        $incomePaisa = 0;
        $expensePaisa = 0;
        foreach ($entries as $entry) {
            foreach ($entry->lines as $line) {
                if ($line->account->type === 'Income') {
                    $incomePaisa += Money::toPaisa((string) $line->credit) - Money::toPaisa((string) $line->debit);
                } elseif ($line->account->type === 'Expense') {
                    $expensePaisa += Money::toPaisa((string) $line->debit) - Money::toPaisa((string) $line->credit);
                }
            }
        }

        return response()->streamDownload(function () use ($rows, $incomePaisa, $expensePaisa): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Type', 'Category', 'Note', 'Amount']);
            foreach ($rows as $row) {
                fputcsv($out, [$row->occurred_on->toDateString(), $row->kind, $row->category, $row->note, $row->amount]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Summary', 'Income', '', '', Money::fromPaisa($incomePaisa)]);
            fputcsv($out, ['Summary', 'Expenses', '', '', Money::fromPaisa($expensePaisa)]);
            fputcsv($out, ['Summary', 'Net', '', '', Money::fromPaisa($incomePaisa - $expensePaisa)]);
            fclose($out);
        }, "accounts-{$from}-{$to}.csv", ['Content-Type' => 'text/csv']);
    }

    public function createAccount(Request $request, TenantContext $context)
    {
        $tenant = $context->tenantOrFail();
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('accounting_accounts', 'code')->where('tenant_id', $tenant->id)->where('branch_id', $context->branchOrFail()->id)],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['Asset', 'Liability', 'Income', 'Expense', 'Equity'])],
            'subtype' => ['nullable', 'string', 'max:30'],
        ]);
        AccountingAccount::create([
            ...$data,
            'tenant_id' => $tenant->id,
            'branch_id' => $context->branchOrFail()->id,
            'is_active' => true,
            'is_system' => false,
        ]);

        return back()->with('success', __('Account created.'));
    }

    public function updateAccount(Request $request, TenantContext $context, AccountingAccount $account)
    {
        abort_unless($account->tenant_id === $context->tenantOrFail()->id
            && ($account->branch_id === null || in_array($account->branch_id, $context->branchIds(), true)), 404);
        abort_if($account->is_system, 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['Asset', 'Liability', 'Income', 'Expense', 'Equity'])],
            'subtype' => ['nullable', 'string', 'max:30'],
        ]);
        $account->update($data);

        return back()->with('success', __('Account updated.'));
    }

    public function deactivateAccount(TenantContext $context, AccountingAccount $account)
    {
        abort_unless($account->tenant_id === $context->tenantOrFail()->id
            && ($account->branch_id === null || in_array($account->branch_id, $context->branchIds(), true)), 404);
        abort_if($account->is_system, 403);
        $account->update(['is_active' => false]);

        return back()->with('success', __('Account deactivated.'));
    }

    public function createTransaction(Request $request, TenantContext $context, Accounting $accounting, AccountResolver $resolver, string $kind)
    {
        abort_unless(in_array($kind, ['expense', 'income', 'transfer'], true), 404);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'category' => [Rule::requiredIf(in_array($kind, ['expense', 'income'], true)), 'nullable', 'string', 'max:100'],
            'account_id' => [Rule::requiredIf(in_array($kind, ['expense', 'income'], true)), 'nullable', 'integer'],
            'from_account_id' => [Rule::requiredIf($kind === 'transfer'), 'nullable', 'integer', 'different:to_account_id'],
            'to_account_id' => [Rule::requiredIf($kind === 'transfer'), 'nullable', 'integer'],
            'description' => ['required', 'string', 'max:500'],
            'occurred_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);
        $tenant = $context->tenantOrFail();
        $branch = $context->branchOrFail();
        $amount = number_format((float) $data['amount'], 2, '.', '');
        $paisa = Money::toPaisa($amount);
        $lines = match ($kind) {
            'expense' => [
                ['account_id' => $resolver->expense($tenant->id, $branch->id)->id, 'debit' => $amount],
                ['account_id' => $this->validatedAssetAccount($data['account_id'], $context)->id, 'credit' => $amount],
            ],
            'income' => [
                ['account_id' => $this->validatedAssetAccount($data['account_id'], $context)->id, 'debit' => $amount],
                ['account_id' => $resolver->otherIncome($tenant->id, $branch->id)->id, 'credit' => $amount],
            ],
            default => [
                ['account_id' => $this->validatedAssetAccount($data['to_account_id'], $context)->id, 'debit' => $amount],
                ['account_id' => $this->validatedAssetAccount($data['from_account_id'], $context)->id, 'credit' => $amount],
            ],
        };
        $attachment = $request->file('photo')?->store('accounting', 'public');

        DB::transaction(function () use ($accounting, $tenant, $branch, $request, $context, $kind, $data, $lines, $paisa, $attachment): void {
            $entry = $accounting->post(
                $tenant->id,
                $branch->id,
                $request->user()->id,
                $kind,
                null,
                $data['description'],
                $lines,
                null,
                CarbonImmutable::parse($data['occurred_on'], $context->timezone())->utc(),
            );
            AccountingTransaction::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'entry_id' => $entry->id,
                'account_id' => $data['account_id'] ?? null,
                'kind' => $kind,
                'category' => $data['category'] ?? null,
                'amount' => Money::fromPaisa($paisa),
                'occurred_on' => $data['occurred_on'],
                'note' => $data['note'] ?? null,
                'attachment_path' => $attachment,
            ]);
        });

        return back()->with('success', __('Transaction recorded.'));
    }

    public function reverseTransaction(Request $request, TenantContext $context, Accounting $accounting, AccountingTransaction $transaction)
    {
        abort_unless($transaction->tenant_id === $context->tenantOrFail()->id
            && in_array($transaction->branch_id, $context->branchIds(), true), 404);
        abort_if($transaction->reversed_at !== null, 422);
        DB::transaction(function () use ($accounting, $transaction, $request): void {
            $reversal = $accounting->reverse($transaction->entry, $request->user()->id);
            $transaction->update(['reversal_entry_id' => $reversal->id, 'reversed_at' => now()]);
        });

        return back()->with('success', __('Transaction reversed.'));
    }

    private function transactionPage(Request $request, TenantContext $context, string $kind): Response
    {
        $transactions = AccountingTransaction::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->whereIn('branch_id', $context->branchIds())
            ->where('kind', $kind)
            ->when($request->filled('search'), fn (Builder $query) => $query->where(
                fn (Builder $q) => $q->where('category', 'like', '%'.$request->string('search').'%')
                    ->orWhere('note', 'like', '%'.$request->string('search').'%'),
            ))
            ->when($request->filled('from'), fn (Builder $query) => $query->whereDate('occurred_on', '>=', $request->string('from')))
            ->when($request->filled('to'), fn (Builder $query) => $query->whereDate('occurred_on', '<=', $request->string('to')))
            ->with(['entry.lines.account', 'account'])
            ->latest('occurred_on')
            ->paginate(25)
            ->withQueryString();
        $accounts = $this->accountsQuery($context->tenantOrFail()->id, $context->branchIds())
            ->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'is_cash']);

        $page = match ($kind) {
            'income' => 'income',
            default => $kind.'s',
        };

        return Inertia::render("accounts/{$page}", [
            'transactions' => $transactions,
            'accounts' => $accounts,
            'kind' => $kind,
            'filters' => $request->only(['search', 'from', 'to']),
        ]);
    }

    /** @param Collection<int, int> $branchIds */
    private function accountsQuery(int $tenantId, $branchIds): Builder
    {
        return AccountingAccount::query()
            ->where('tenant_id', $tenantId)
            ->where(fn (Builder $query) => $query->whereNull('branch_id')->orWhereIn('branch_id', $branchIds));
    }

    private function entryQuery(TenantContext $context): Builder
    {
        return AccountingEntry::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->whereIn('branch_id', $context->branchIds());
    }

    private function recentEntries(int $tenantId, $branchIds)
    {
        return AccountingEntry::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('branch_id', $branchIds)
            ->with('lines.account')
            ->latest('posted_at')
            ->limit(25)
            ->get();
    }

    private function normalBalancePaisa(AccountingAccount $account, string|int|float $debits, string|int|float $credits): int
    {
        $debitPaisa = Money::toPaisa(number_format((float) $debits, 2, '.', ''));
        $creditPaisa = Money::toPaisa(number_format((float) $credits, 2, '.', ''));

        return in_array($account->type, ['Liability', 'Income', 'Equity'], true)
            ? $creditPaisa - $debitPaisa
            : $debitPaisa - $creditPaisa;
    }

    private function validatedAssetAccount(int|string|null $accountId, TenantContext $context): AccountingAccount
    {
        abort_if($accountId === null, 422);

        return $this->accountsQuery($context->tenantOrFail()->id, $context->branchIds())
            ->whereKey($accountId)
            ->where('is_active', true)
            ->where('is_cash', true)
            ->firstOrFail();
    }
}
