<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One person's time at one register, from opening to closing the cash.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $branch_id
 * @property int $register_id
 * @property int $opened_by
 * @property Carbon $opened_at
 * @property string $opening_cash
 * @property int|null $closed_by
 * @property Carbon|null $closed_at
 * @property string|null $expected_cash
 * @property string|null $counted_cash
 * @property string|null $difference
 * @property string $status
 * @property string|null $notes
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Branch $branch
 * @property CashRegister $register
 * @property User $opener
 * @property User|null $closer
 * @property User|null $approver
 */
class CashShift extends Model
{
    use BelongsToTenant;

    public const OPEN = 'open';

    public const CLOSED = 'closed';

    protected $fillable = [
        'branch_id', 'register_id', 'opened_by', 'opened_at', 'opening_cash', 'status', 'notes',
        'open_register_id', 'open_user_id', 'closed_by', 'closed_at', 'expected_cash',
        'counted_cash', 'difference', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
            'approved_at' => 'immutable_datetime',
            'opening_cash' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'counted_cash' => 'decimal:2',
            'difference' => 'decimal:2',
        ];
    }

    /** A closed shift is a finished record: a manager can approve it, and nothing else. */
    protected static function booted(): void
    {
        static::updating(function (CashShift $shift): void {
            $changed = array_diff(array_keys($shift->getDirty()), ['approved_by', 'approved_at', 'updated_at']);

            if ($shift->getOriginal('status') === self::CLOSED && $changed !== []) {
                throw new LogicException('A closed cash shift cannot be changed.');
            }
        });
        static::deleting(fn () => throw new LogicException('Cash shifts cannot be deleted.'));
    }

    public function isOpen(): bool
    {
        return $this->status === self::OPEN;
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<CashRegister, $this> */
    public function register(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class);
    }

    /** @return BelongsTo<User, $this> */
    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<CashMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class, 'shift_id');
    }

    /** @return HasMany<Sale, $this> */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'shift_id');
    }
}
