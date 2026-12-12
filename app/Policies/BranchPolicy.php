<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;
use App\Services\TenantContext;

class BranchPolicy
{
    public function __construct(private TenantContext $context) {}

    public function create(User $user): bool
    {
        $tenant = $this->context->tenant();

        return $tenant !== null && $user->isAdminOf($tenant);
    }

    /** Owners manage every branch; managers only the branches granted to them. */
    public function update(User $user, Branch $branch): bool
    {
        $tenant = $this->context->tenant();

        return $tenant !== null
            && $user->managesIn($tenant)
            && $user->accessibleBranches($tenant)->contains('id', $branch->getKey());
    }
}
