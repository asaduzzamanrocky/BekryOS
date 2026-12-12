<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Pivot;

class Branch extends Model
{
    use AuditsChanges, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'timezone',
    ];

    /** A branch can sell only with an open register, so it always starts with one. */
    protected static function booted(): void
    {
        static::created(fn (Branch $branch) => $branch->registers()->create(['name' => 'Register 1']));
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return HasOne<BranchSetting, $this> */
    public function settings(): HasOne
    {
        return $this->hasOne(BranchSetting::class)->withDefault();
    }

    /** @return HasMany<CashRegister, $this> */
    public function registers(): HasMany
    {
        return $this->hasMany(CashRegister::class);
    }

    /** @return HasMany<DeliveryPartner, $this> */
    public function deliveryPartners(): HasMany
    {
        return $this->hasMany(DeliveryPartner::class);
    }

    /** @return HasMany<DeliveryZone, $this> */
    public function deliveryZones(): HasMany
    {
        return $this->hasMany(DeliveryZone::class);
    }

    /** @return HasMany<Sale, $this> */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /** @return BelongsToMany<User, $this, Pivot, 'pivot'> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_branch_access')
            ->withPivot('tenant_id')
            ->withTimestamps();
    }

    protected function auditSubject(): string
    {
        return 'Branch: '.$this->name;
    }

    protected function auditsAsList(): bool
    {
        return true;
    }
}
