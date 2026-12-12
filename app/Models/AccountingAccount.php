<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingAccount extends Model
{
    protected $fillable = [
        'tenant_id', 'branch_id', 'code', 'name', 'type',
        'subtype', 'is_cash', 'is_active', 'is_system',
    ];

    protected function casts(): array
    {
        return ['is_cash' => 'boolean', 'is_active' => 'boolean', 'is_system' => 'boolean'];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return HasMany<AccountingLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(AccountingLine::class, 'account_id');
    }
}
