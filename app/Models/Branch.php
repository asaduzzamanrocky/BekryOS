<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\DB;

class Branch extends Model
{
    use AuditsChanges, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'timezone',
    ];

    /** A branch can sell only with an open register, so it always starts with one. */
    protected static function booted(): void
    {
        static::created(function (Branch $branch): void {
            $branch->registers()->create(['name' => 'Register 1']);

            $accounts = [
                ['1000', 'Cash', 'Asset', 'cash'], ['1010', 'Bank', 'Asset', 'bank'],
                ['1020', 'bKash', 'Asset', 'mobile_wallet'], ['1030', 'Nagad', 'Asset', 'mobile_wallet'],
                ['1100', 'COD receivable', 'Asset', 'cod_receivable'],
                ['1040', 'Rocket', 'Asset', 'mobile_wallet'], ['1050', 'Card clearing', 'Asset', 'card_clearing'],
                ['1200', 'Inventory', 'Asset', 'inventory'], ['2100', 'VAT payable', 'Liability', 'vat_payable'],
                ['3000', 'Owner equity', 'Equity', 'equity'], ['4000', 'Sales revenue', 'Income', 'sales'],
                ['4100', 'Delivery income', 'Income', 'delivery_income'], ['4900', 'Other income', 'Income', 'other_income'],
                ['5100', 'Cost of goods and wastage', 'Expense', 'wastage'], ['6000', 'General expense', 'Expense', 'expense'],
                ['6900', 'Cash over/short', 'Expense', 'cash_over_short'],
            ];
            foreach ($accounts as [$code,$name,$type,$subtype]) {
                $exists = DB::table('accounting_accounts')->where('tenant_id', $branch->tenant_id)->where('branch_id', $branch->id)->where('code', $code)->exists();
                if (! $exists) {
                    DB::table('accounting_accounts')->insert([
                        'tenant_id' => $branch->tenant_id, 'branch_id' => $branch->id, 'code' => $code, 'name' => $name, 'type' => $type, 'subtype' => $subtype,
                        'is_cash' => in_array($subtype, ['cash', 'bank', 'mobile_wallet', 'card_clearing'], true), 'is_active' => true, 'is_system' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }

            $systems = [
                ['cash', 'Cash', 'নগদ', 'cash', '1000', true, false],
                ['card', 'Card', 'কার্ড', 'card', '1050', false, false],
                ['bkash', 'bKash', 'বিকাশ', 'mobile_wallet', '1020', true, true],
                ['nagad', 'Nagad', 'নগদ', 'mobile_wallet', '1030', true, true],
                ['rocket', 'Rocket', 'রকেট', 'mobile_wallet', '1040', true, true],
            ];
            foreach ($systems as $index => [$code,$en,$bn,$type,$accountCode,$active,$requires]) {
                $methodId = DB::table('payment_methods')->where('tenant_id', $branch->tenant_id)->where('code', $code)->value('id');
                if (! $methodId) {
                    $accountId = DB::table('accounting_accounts')->where('tenant_id', $branch->tenant_id)->where('branch_id', $branch->id)->where('code', $accountCode)->value('id');
                    $methodId = DB::table('payment_methods')->insertGetId([
                        'tenant_id' => $branch->tenant_id, 'code' => $code, 'name_en' => $en, 'name_bn' => $bn, 'type' => $type,
                        'wallet_number' => null, 'account_kind' => null, 'fee_percent' => 0, 'customer_pays_fee' => false,
                        'requires_trx_id' => $requires, 'accounting_account_id' => $accountId, 'sort_order' => $index, 'is_system' => true, 'is_active' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                $pivotExists = DB::table('branch_payment_methods')->where('branch_id', $branch->id)->where('payment_method_id', $methodId)->exists();
                if (! $pivotExists) {
                    DB::table('branch_payment_methods')->insert([
                        'branch_id' => $branch->id, 'payment_method_id' => $methodId, 'is_active' => $code === 'cash',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return HasOne<BranchSetting, $this> */
    public function settings(): HasOne
    {
        return $this->hasOne(BranchSetting::class)->withDefault();
    }

    /** @return HasMany<CashRegister, $this> */
    public function registers(): HasMany
    {
        return $this->hasMany(CashRegister::class);
    }

    /** @return HasMany<DeliveryPartner, $this> */
    public function deliveryPartners(): HasMany
    {
        return $this->hasMany(DeliveryPartner::class);
    }

    /** @return HasMany<DeliveryZone, $this> */
    public function deliveryZones(): HasMany
    {
        return $this->hasMany(DeliveryZone::class);
    }

    /** @return HasMany<Sale, $this> */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /** @return BelongsToMany<User, $this, Pivot, 'pivot'> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_branch_access')
            ->withPivot('tenant_id')
            ->withTimestamps();
    }

    protected function auditSubject(): string
    {
        return 'Branch: '.$this->name;
    }

    protected function auditsAsList(): bool
    {
        return true;
    }
}
