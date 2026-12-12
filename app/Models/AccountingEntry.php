<?php

namespace App\Models;

use LogicException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingEntry extends Model
{
    protected $fillable = [
        'tenant_id', 'branch_id', 'created_by', 'reversal_of_id',
        'entry_no', 'source_type', 'source_id', 'description', 'posted_at',
    ];

    protected function casts(): array
    {
        return ['posted_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Accounting entries are immutable.'));
        static::deleting(fn () => throw new LogicException('Accounting entries are immutable.'));
    }

    /** @return HasMany<AccountingLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(AccountingLine::class, 'entry_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
