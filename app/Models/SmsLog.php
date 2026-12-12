<?php

namespace App\Models;

use App\Enums\SmsDriver;
use App\Enums\SmsStatus;
use App\Enums\SmsTemplate;
use App\Models\Concerns\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $tenant_id
 * @property SmsTemplate|null $template
 * @property SmsDriver $driver
 * @property string $to
 * @property string $message
 * @property SmsStatus $status
 * @property string|null $provider_response
 * @property string|null $cost
 * @property CarbonImmutable $created_at
 */
class SmsLog extends Model
{
    use BelongsToTenant;

    protected $fillable = ['branch_id', 'template', 'driver', 'to', 'message', 'status', 'provider_response', 'cost'];

    protected function casts(): array
    {
        return [
            'template' => SmsTemplate::class,
            'driver' => SmsDriver::class,
            'status' => SmsStatus::class,
            'cost' => 'decimal:4',
            'created_at' => 'immutable_datetime',
        ];
    }
}
