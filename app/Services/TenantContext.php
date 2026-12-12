<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Support\Collection;
use LogicException;

class TenantContext
{
    private ?Tenant $tenant = null;

    private ?Branch $branch = null;

    /** @var Collection<int, Branch>|null Set only while an owner views all branches together. */
    private ?Collection $allBranches = null;

    public function set(Tenant $tenant, ?Branch $branch = null): void
    {
        $this->tenant = $tenant;
        $this->branch = $branch;
        $this->allBranches = null;
    }

    /**
     * @param  Collection<int, Branch>  $branches
     */
    public function setAllBranches(Tenant $tenant, Collection $branches): void
    {
        $this->set($tenant);
        $this->allBranches = $branches;
    }

    public function clear(): void
    {
        $this->tenant = null;
        $this->branch = null;
        $this->allBranches = null;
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

    public function viewsAllBranches(): bool
    {
        return $this->allBranches !== null;
    }

    /**
     * The branches the current view covers: the active one, or all of them.
     *
     * @return Collection<int, Branch>
     */
    public function branches(): Collection
    {
        return $this->allBranches ?? collect([$this->branchOrFail()]);
    }

    /**
     * @return list<int>
     */
    public function branchIds(): array
    {
        return array_values($this->branches()->map(fn (Branch $branch): int => $branch->id)->all());
    }

    public function timezone(): string
    {
        return $this->branch->timezone ?? $this->tenantOrFail()->timezone;
    }
}
