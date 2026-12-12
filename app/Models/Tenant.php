<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Pivot;

class Tenant extends Model
{
    use AuditsChanges;

    protected $fillable = [
        'name',
        'currency_code',
        'timezone',
    ];

    /** @return HasMany<Branch, $this> */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /** @return HasOne<TenantSetting, $this> */
    public function settings(): HasOne
    {
        return $this->hasOne(TenantSetting::class)->withDefault();
    }

    /** @return HasOne<SmsSetting, $this> */
    public function smsSettings(): HasOne
    {
        return $this->hasOne(SmsSetting::class)->withDefault();
    }

    /** @return BelongsToMany<User, $this, Pivot, 'pivot'> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tenant_users')
            ->withPivot('role', 'is_active')
            ->withTimestamps();
    }

    protected function auditSubject(): string
    {
        return 'Business';
    }
}
