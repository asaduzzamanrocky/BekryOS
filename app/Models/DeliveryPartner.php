<?php

namespace App\Models;

use App\Enums\DeliveryDriver;
use App\Models\Concerns\AuditsChanges;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasCredentials;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $branch_id
 * @property DeliveryDriver $driver
 * @property bool $is_enabled
 */
class DeliveryPartner extends Model
{
    use AuditsChanges, BelongsToTenant, HasCredentials;

    protected $fillable = ['branch_id', 'driver', 'is_enabled'];

    protected $attributes = ['is_enabled' => false];

    protected function casts(): array
    {
        return [
            'driver' => DeliveryDriver::class,
            'is_enabled' => 'boolean',
        ];
    }

    protected function auditSubject(): string
    {
        return 'Delivery partner: '.$this->driver->text();
    }
}
