<?php

namespace App\Models;

use App\Enums\CashMovementType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * A line in the cash book. Written once: a mistake is corrected with a new entry.
 *
 * @property int $id
 * @property int $shift_id
 * @property int|null $sale_id
 * @property CashMovementType $type
 * @property string $amount
 * @property string|null $reason
 * @property int $created_by
 * @property int|null $approved_by
 * @property Carbon $created_at
 * @property User $creator
 * @property User|null $approver
 */
class CashMovement extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $fillable = [
        'branch_id', 'shift_id', 'sale_id', 'type', 'amount', 'reason', 'created_by', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => CashMovementType::class,
            'amount' => 'decimal:2',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Cash movements cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Cash movements cannot be deleted.'));
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
