<?php

namespace App\Models;

use App\Enums\DeliveryDriver;
use App\Enums\ParcelStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * One booked delivery. Orders will point here once they exist.
 *
 * @property DeliveryDriver $driver
 * @property string $charge
 * @property string $cod_amount
 * @property ParcelStatus $status
 */
class DeliveryParcel extends Model
{
    use BelongsToTenant;

    protected $fillable = ['branch_id', 'driver', 'courier_name', 'tracking_id', 'charge', 'cod_amount', 'status'];

    protected function casts(): array
    {
        return [
            'driver' => DeliveryDriver::class,
            'charge' => 'decimal:2',
            'cod_amount' => 'decimal:2',
            'status' => ParcelStatus::class,
        ];
    }
}
