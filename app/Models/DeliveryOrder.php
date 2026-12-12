<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryOrder extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'branch_id', 'sale_id', 'zone_id', 'rider_id', 'order_type',
        'customer_name', 'customer_phone', 'address', 'delivery_charge',
        'scheduled_at', 'time_slot', 'note', 'payment_mode', 'cod_amount',
        'cod_settled_at', 'courier_name', 'tracking_id', 'status',
    ];

    protected function casts(): array
    {
        return [
            'delivery_charge' => 'decimal:2',
            'cod_amount' => 'decimal:2',
            'scheduled_at' => 'immutable_datetime',
            'cod_settled_at' => 'immutable_datetime',
        ];
    }

    public function getChargeAttribute(): string
    {
        return (string) $this->delivery_charge;
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return BelongsTo<DeliveryZone, $this> */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    /** @return BelongsTo<DeliveryRider, $this> */
    public function rider(): BelongsTo
    {
        return $this->belongsTo(DeliveryRider::class);
    }

    /** @return HasMany<DeliveryStatusHistory, $this> */
    public function history(): HasMany
    {
        return $this->hasMany(DeliveryStatusHistory::class)->orderBy('created_at');
    }
}
