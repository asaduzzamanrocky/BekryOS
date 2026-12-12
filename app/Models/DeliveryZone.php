<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $charge
 */
class DeliveryZone extends Model
{
    use BelongsToTenant;

    protected $fillable = ['branch_id', 'name', 'charge'];

    protected function casts(): array
    {
        return ['charge' => 'decimal:2'];
    }
}
