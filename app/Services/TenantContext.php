<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Tenant;
use LogicException;

class TenantContext
{
    private ?Tenant $tenant = null;

    private ?Branch $branch = null;

    public function set(Tenant $tenant, ?Branch $branch = null): void
    {
        $this->tenant = $tenant;
        $this->branch = $branch;
    }

    public function clear(): void
    {
        $this->tenant = null;
        $this->branch = null;
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function tenantOrFail(): Tenant
    {
        return $this->tenant ?? throw new LogicException('Tenant context is required.');
    }

    public function branch(): ?Branch
    {
        return $this->branch;
    }

    public function branchOrFail(): Branch
    {
        return $this->branch ?? throw new LogicException('Branch context is required.');
    }
}
