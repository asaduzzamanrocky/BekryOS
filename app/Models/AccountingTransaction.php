<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingTransaction extends Model
{
    protected $fillable = [
        'tenant_id',
        'branch_id',
        'entry_id',
        'reversal_entry_id',
        'account_id',
        'kind',
        'category',
        'amount',
        'occurred_on',
        'note',
        'attachment_path',
        'reversed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'occurred_on' => 'date:Y-m-d',
            'reversed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<AccountingEntry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(AccountingEntry::class, 'entry_id');
    }

    /** @return BelongsTo<AccountingAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class);
    }
}
