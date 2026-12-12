<?php

namespace App\Models\Concerns;

use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            $tenant = app(TenantContext::class)->tenant();

            if ($tenant === null) {
                throw new LogicException('Tenant context is required to query tenant-owned records.');
            }

            $builder->where(
                $builder->getModel()->qualifyColumn('tenant_id'),
                $tenant->getKey(),
            );
        });

        static::saving(function (Model $model): void {
            $tenant = app(TenantContext::class)->tenantOrFail();

            if ($model->exists && (int) $model->getAttribute('tenant_id') !== (int) $tenant->getKey()) {
                throw new LogicException('A tenant-owned record cannot be saved outside its tenant context.');
            }

            $model->setAttribute('tenant_id', $tenant->getKey());
        });
    }
}
