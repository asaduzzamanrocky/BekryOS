<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $branch_id
 * @property int|null $shift_id
 * @property string $uuid
 * @property string $invoice_no
 * @property string $subtotal
 * @property string $discount
 * @property string $total
 * @property string $currency_code
 * @property string $status
 * @property string|null $customer_name
 * @property string|null $customer_phone
 * @property Carbon $sold_at
 * @property Tenant $tenant
 * @property Branch $branch
 */
class Sale extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'branch_id',
        'shift_id',
        'uuid',
        'invoice_no',
        'subtotal',
        'discount',
        'vat_rate',
        'vat_amount',
        'prices_include_vat',
        'total',
        'currency_code',
        'status',
        'sold_at',
        'customer_name',
        'customer_phone',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'vat_rate' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'prices_include_vat' => 'boolean',
            'total' => 'decimal:2',
            'sold_at' => 'immutable_datetime',
        ];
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

    /** @return BelongsTo<CashShift, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class, 'shift_id');
    }

    /** @return HasMany<SaleItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasOne<DeliveryOrder, $this> */
    public function deliveryOrder(): HasOne
    {
        return $this->hasOne(DeliveryOrder::class);
    }
}
