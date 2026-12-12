<?php

namespace App\Models;

use App\Enums\AuditAction;
use App\Models\Concerns\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Who did what. Rows are only ever added.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $user_name
 * @property AuditAction $action
 * @property string|null $subject
 * @property array<string, array{old: scalar|null, new: scalar|null}|null>|null $changes Null stands for a secret: changed, but not what.
 * @property CarbonImmutable $created_at
 * @property Branch|null $branch
 */
class AuditLog extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $fillable = ['branch_id', 'user_id', 'user_name', 'action', 'subject', 'changes'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The audit log cannot be changed.'));
        static::deleting(fn () => throw new LogicException('The audit log cannot be changed.'));
    }

    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'changes' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
