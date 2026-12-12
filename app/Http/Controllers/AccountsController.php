<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\AccountingEntry;
use App\Services\Accounting;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AccountsController extends Controller
{
    public function index(TenantContext $context): Response
    {
        $branchIds = $context->branchIds();
        $accounts = AccountingAccount::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->where(fn ($query) => $query->whereNull('branch_id')->orWhereIn('branch_id', $branchIds))
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $entries = AccountingEntry::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->when($context->branchOrFail()->id, fn ($query, $branchId) => $query->where('branch_id', $branchId))
            ->with('lines.account')
            ->latest('posted_at')
            ->limit(50)
            ->get();

        $balances = $accounts->map(function (AccountingAccount $account) use ($entries) {
            $debit = $entries->flatMap->lines
                ->where('account_id', $account->id)
                ->sum(fn ($line) => (float) $line->debit);
            $credit = $entries->flatMap->lines
                ->where('account_id', $account->id)
                ->sum(fn ($line) => (float) $line->credit);

            return [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'balance' => $account->type === 'Liability' || $account->type === 'Income' || $account->type === 'Equity'
                    ? $credit - $debit
                    : $debit - $credit,
            ];
        });

        return Inertia::render('accounts/index', [
            'accounts' => $balances,
            'entries' => $entries->map(fn (AccountingEntry $entry): array => [
                'id' => $entry->id,
                'entry_no' => $entry->entry_no,
                'description' => $entry->description,
                'posted_at' => $entry->posted_at->toIso8601String(),
                'lines' => $entry->lines->map(fn ($line): array => [
                    'account' => $line->account->name,
                    'debit' => (float) $line->debit,
                    'credit' => (float) $line->credit,
                ]),
            ]),
        ]);
    }

    public function expense(Request $request, TenantContext $context, Accounting $accounting)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'description' => ['required', 'string', 'max:500'],
            'paid_from_account_id' => ['required', 'integer'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);

        $branch = $context->branchOrFail();
        $tenant = $context->tenantOrFail();
        $expense = AccountingAccount::query()
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $branch->id)
            ->where('subtype', 'expense')
            ->firstOrFail();
        $paidFrom = AccountingAccount::query()
            ->whereKey($data['paid_from_account_id'])
            ->where('tenant_id', $tenant->id)
            ->where(fn ($query) => $query->whereNull('branch_id')->orWhere('branch_id', $branch->id))
            ->first();

        if (! $paidFrom) {
            throw ValidationException::withMessages(['paid_from_account_id' => __('Choose a valid account.')]);
        }

        $amount = number_format((float) $data['amount'], 2, '.', '');
        $accounting->post($tenant->id, $branch->id, $request->user()->id, 'expense', null,
            trim($data['category'].' '.$data['description']), [
                ['account_id' => $expense->id, 'debit' => $amount],
                ['account_id' => $paidFrom->id, 'credit' => $amount],
            ]);

        return back()->with('success', __('Expense recorded.'));
    }

    public function transfer(Request $request, TenantContext $context, Accounting $accounting)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'from_account_id' => ['required', 'integer', 'different:to_account_id'],
            'to_account_id' => ['required', 'integer'],
            'description' => ['required', 'string', 'max:500'],
        ]);

        $branch = $context->branchOrFail();
        $tenant = $context->tenantOrFail();
        $accountIds = [(int) $data['from_account_id'], (int) $data['to_account_id']];
        $accounts = AccountingAccount::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('id', $accountIds)
            ->where(fn ($query) => $query->whereNull('branch_id')->orWhere('branch_id', $branch->id))
            ->get()->keyBy('id');

        if ($accounts->count() !== 2) {
            throw ValidationException::withMessages(['to_account_id' => __('Choose valid accounts.')]);
        }

        $amount = number_format((float) $data['amount'], 2, '.', '');
        $accounting->post($tenant->id, $branch->id, $request->user()->id, 'transfer', null,
            $data['description'], [
                ['account_id' => (int) $data['to_account_id'], 'debit' => $amount],
                ['account_id' => (int) $data['from_account_id'], 'credit' => $amount],
            ]);

        return back()->with('success', __('Transfer recorded.'));
    }
}
