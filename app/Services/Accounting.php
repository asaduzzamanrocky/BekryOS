<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingEntry;
use App\Models\AccountingLine;
use App\Support\Money;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class Accounting
{
    /** @param list<array{account_id: int, debit?: string|int|float, credit?: string|int|float}> $lines */
    public function post(
        int $tenantId,
        ?int $branchId,
        ?int $createdBy,
        string $sourceType,
        ?int $sourceId,
        string $description,
        array $lines,
        ?int $reversalOfId = null,
        ?DateTimeInterface $postedAt = null,
    ): AccountingEntry {
        if (count($lines) < 2) {
            throw new LogicException('A journal entry must contain at least two lines.');
        }

        $debits = 0;
        $credits = 0;
        foreach ($lines as $line) {
            $debit = Money::toPaisa(number_format((float) ($line['debit'] ?? 0), 2, '.', ''));
            $credit = Money::toPaisa(number_format((float) ($line['credit'] ?? 0), 2, '.', ''));
            if ($debit < 0 || $credit < 0 || ($debit > 0 && $credit > 0)) {
                throw new LogicException('Journal lines must contain non-negative amounts on one side only.');
            }
            $debits += $debit;
            $credits += $credit;
        }

        if ($debits <= 0 || $debits !== $credits) {
            throw new LogicException('Double-entry journal does not balance.');
        }

        $accountIds = array_values(array_unique(array_column($lines, 'account_id')));
        $accounts = AccountingAccount::query()
            ->whereIn('id', $accountIds)
            ->where('tenant_id', $tenantId)
            ->where(function ($query) use ($branchId) {
                $query->whereNull('branch_id')->when($branchId !== null, fn ($q) => $q->orWhere('branch_id', $branchId));
            })
            ->get()
            ->keyBy('id');
        if ($accounts->count() !== count($accountIds)) {
            throw new LogicException('Journal lines must reference accounts in the same tenant and branch.');
        }

        return DB::transaction(function () use ($tenantId, $branchId, $createdBy, $sourceType, $sourceId, $description, $lines, $reversalOfId, $postedAt): AccountingEntry {
            if ($sourceId !== null && $reversalOfId === null) {
                $existing = AccountingEntry::query()
                    ->where('tenant_id', $tenantId)
                    ->where('source_type', $sourceType)
                    ->where('source_id', $sourceId)
                    ->first();
                if ($existing) {
                    return $existing->load('lines.account');
                }
            }

            $entry = AccountingEntry::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'created_by' => $createdBy,
                'reversal_of_id' => $reversalOfId,
                'entry_no' => 'JE-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'description' => $description,
                'posted_at' => $postedAt ?? now(),
            ]);

            foreach ($lines as $line) {
                AccountingLine::create([
                    'entry_id' => $entry->id,
                    'account_id' => $line['account_id'],
                    'debit' => number_format((float) ($line['debit'] ?? 0), 2, '.', ''),
                    'credit' => number_format((float) ($line['credit'] ?? 0), 2, '.', ''),
                ]);
            }

            return $entry->load('lines.account');
        });
    }

    public function reverse(AccountingEntry $entry, int $createdBy): AccountingEntry
    {
        return DB::transaction(function () use ($entry, $createdBy): AccountingEntry {
            $entry = AccountingEntry::query()->lockForUpdate()->findOrFail($entry->id);
            if ($entry->reversal_of_id !== null || AccountingEntry::where('reversal_of_id', $entry->id)->exists()) {
                throw new LogicException('This accounting entry has already been reversed.');
            }

            $entry->load('lines');
            $lines = $entry->lines->map(fn (AccountingLine $line): array => [
                'account_id' => $line->account_id,
                'debit' => (string) $line->credit,
                'credit' => (string) $line->debit,
            ])->all();

            return $this->post(
                $entry->tenant_id,
                $entry->branch_id,
                $createdBy,
                'reversal',
                $entry->id,
                'Reversal of '.$entry->entry_no,
                $lines,
                $entry->id,
                now(),
            );
        });
    }
}
