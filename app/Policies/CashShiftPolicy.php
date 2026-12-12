<?php

namespace App\Policies;

use App\Models\CashShift;
use App\Models\User;
use App\Services\TenantContext;

/** Cashiers have their own shift only. Managers have every shift in their branches. */
class CashShiftPolicy
{
    public function __construct(private TenantContext $context) {}

    public function view(User $user, CashShift $shift): bool
    {
        return $this->isOwn($user, $shift) || $this->managesBranch($user, $shift);
    }

    public function close(User $user, CashShift $shift): bool
    {
        return $this->view($user, $shift);
    }

    /** Nobody signs off their own difference, except an owner, who has no one above them. */
    public function approve(User $user, CashShift $shift): bool
    {
        return $this->managesBranch($user, $shift)
            && ($shift->opened_by !== $user->id || $user->isAdminOf($this->context->tenantOrFail()));
    }

    private function isOwn(User $user, CashShift $shift): bool
    {
        return $shift->opened_by === $user->id
            && $user->accessibleBranches($this->context->tenantOrFail())->contains('id', $shift->branch_id);
    }

    private function managesBranch(User $user, CashShift $shift): bool
    {
        return $user->can('update', $shift->branch);
    }
}
