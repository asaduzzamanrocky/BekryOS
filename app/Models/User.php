<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property-read Pivot|null $pivot
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** @return BelongsToMany<Tenant, $this, Pivot, 'pivot'> */
    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_users')
            ->withPivot('role', 'is_active')
            ->withTimestamps();
    }

    /**
     * The bakeries this person may work in right now. Deactivated staff keep
     * their membership record but lose all access.
     *
     * @return BelongsToMany<Tenant, $this, Pivot, 'pivot'>
     */
    public function activeTenants(): BelongsToMany
    {
        return $this->tenants()->wherePivot('is_active', true);
    }

    /** @return HasOne<UserPreference, $this> */
    public function preferences(): HasOne
    {
        return $this->hasOne(UserPreference::class)->withDefault();
    }

    /** @return BelongsToMany<Branch, $this, Pivot, 'pivot'> */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'user_branch_access')
            ->withPivot('tenant_id')
            ->withTimestamps();
    }

    public function roleIn(Tenant $tenant): ?string
    {
        return $this->activeTenants()->whereKey($tenant->getKey())->value('tenant_users.role');
    }

    public function isAdminOf(Tenant $tenant): bool
    {
        return in_array($this->roleIn($tenant), ['owner', 'admin'], true);
    }

    /** Owners everywhere, managers within the branches granted to them. */
    public function managesIn(Tenant $tenant): bool
    {
        return in_array($this->roleIn($tenant), ['owner', 'admin', 'manager'], true);
    }

    /**
     * Owners and admins reach every branch of their bakery; everyone else only
     * the branches granted to them.
     *
     * @return Collection<int, Branch>
     */
    public function accessibleBranches(Tenant $tenant): Collection
    {
        $query = $this->isAdminOf($tenant)
            ? Branch::query()
            : Branch::query()->whereHas('users', fn ($users) => $users
                ->whereKey($this->getKey())
                ->where('user_branch_access.tenant_id', $tenant->getKey()));

        return $query
            ->withoutGlobalScope('tenant')
            ->where('branches.tenant_id', $tenant->getKey())
            ->orderBy('branches.id')
            ->get();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
