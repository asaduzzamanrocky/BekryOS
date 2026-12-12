<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $charge
 */
class DeliveryZone extends Model
{
    use AuditsChanges, BelongsToTenant;

    protected $fillable = ['branch_id', 'name', 'charge'];

    protected function casts(): array
    {
        return ['charge' => 'decimal:2'];
    }

    protected function auditSubject(): string
    {
        return 'Delivery zone: '.$this->name;
    }

    protected function auditsAsList(): bool
    {
        return true;
    }
}
