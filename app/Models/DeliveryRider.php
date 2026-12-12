<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryRider extends Model
{
    use BelongsToTenant;

    protected $fillable = ['branch_id', 'name', 'phone', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<DeliveryOrder, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(DeliveryOrder::class, 'rider_id');
    }
}
