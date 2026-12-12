<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingEntry;
use App\Models\AccountingLine;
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
    ): AccountingEntry {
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
        $debits = 0;
        $credits = 0;

        foreach ($lines as $line) {
            $debits += (float) ($line['debit'] ?? 0);
            $credits += (float) ($line['credit'] ?? 0);
        }

        if (abs($debits - $credits) > 0.004) {
            throw new LogicException('Double-entry journal does not balance.');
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
            'posted_at' => now(),
        ]);

        foreach ($lines as $line) {
            AccountingAccount::query()
                ->whereKey($line['account_id'])
                ->where('tenant_id', $tenantId)
                ->where(function ($query) use ($branchId) {
                    $query->whereNull('branch_id')->when($branchId !== null, fn ($q) => $q->orWhere('branch_id', $branchId));
                })
                ->firstOrFail();

            AccountingLine::create([
                'entry_id' => $entry->id,
                'account_id' => $line['account_id'],
                'debit' => number_format((float) ($line['debit'] ?? 0), 2, '.', ''),
                'credit' => number_format((float) ($line['credit'] ?? 0), 2, '.', ''),
            ]);
        }

        return $entry->load('lines.account');
    }

    public function reverse(AccountingEntry $entry, int $createdBy): AccountingEntry
    {
        if ($entry->reversal_of_id !== null || AccountingEntry::where('reversal_of_id', $entry->id)->exists()) {
            throw new LogicException('This accounting entry has already been reversed.');
        }

        $entry = $entry->load('lines');
        $lines = $entry->lines->map(fn (AccountingLine $line): array => [
            'account_id' => $line->account_id,
            'debit' => (string) $line->credit,
            'credit' => (string) $line->debit,
        ])->all();

        $reversal = $this->post(
            $entry->tenant_id,
            $entry->branch_id,
            $createdBy,
            'reversal',
            $entry->id,
            'Reversal of '.$entry->entry_no,
            $lines,
            $entry->id,
        );

        return $reversal;
    }
}
