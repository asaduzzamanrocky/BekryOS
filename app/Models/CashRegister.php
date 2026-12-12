<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $branch_id
 * @property string $name
 * @property bool $is_active
 * @property CashShift|null $openShift
 */
class CashRegister extends Model
{
    use AuditsChanges, BelongsToTenant;

    protected $fillable = ['branch_id', 'name', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasOne<CashShift, $this> */
    public function openShift(): HasOne
    {
        return $this->hasOne(CashShift::class, 'open_register_id');
    }

    protected function auditSubject(): string
    {
        return 'Register: '.$this->name;
    }

    protected function auditsAsList(): bool
    {
        return true;
    }
}
