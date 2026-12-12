<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PaymentMethod extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'code', 'name_en', 'name_bn', 'type', 'icon_path', 'qr_path',
        'wallet_number', 'account_kind', 'fee_percent', 'customer_pays_fee',
        'requires_trx_id', 'accounting_account_id', 'sort_order', 'is_system', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'fee_percent' => 'decimal:2',
            'customer_pays_fee' => 'boolean',
            'requires_trx_id' => 'boolean',
            'accounting_account_id' => 'integer',
            'sort_order' => 'integer',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<AccountingAccount, $this> */
    public function accountingAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'accounting_account_id');
    }

    /** @return BelongsToMany<Branch, $this> */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_payment_methods')
            ->withPivot(['is_active', 'wallet_number_override'])
            ->withTimestamps();
    }
}
