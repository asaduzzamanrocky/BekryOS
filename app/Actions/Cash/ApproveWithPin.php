<?php

namespace App\Actions\Cash;

use App\Models\Branch;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Lets a manager approve something on the cashier's screen by typing their own PIN. */
class ApproveWithPin
{
    private const ATTEMPTS = 5;

    private const LOCKED_SECONDS = 300;

    public function __construct(private TenantContext $context) {}

    /**
     * Everyone who could approve for this branch: they manage it and have set a PIN.
     *
     * @return Collection<int, User>
     */
    public function approvers(Branch $branch): Collection
    {
        $tenant = $this->context->tenantOrFail();

        return $tenant->users()
            ->withPivot('approval_pin')
            ->wherePivot('is_active', true)
            ->wherePivotIn('role', ['owner', 'admin', 'manager'])
            ->wherePivotNotNull('approval_pin')
            ->orderBy('users.name')
            ->get()
            ->filter(fn (User $user): bool => $user->accessibleBranches($tenant)->contains('id', $branch->getKey()))
            ->values()
            ->toBase();
    }

    public function handle(Branch $branch, ?int $approverId, ?string $pin): User
    {
        // Counted per manager and branch, so guessing cannot move to another cashier login.
        $key = "approval-pin:{$branch->getKey()}:{$approverId}";

        if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS)) {
            throw ValidationException::withMessages([
                'pin' => __('Too many wrong PINs. Try again in a few minutes.'),
            ]);
        }

        $approver = $this->approvers($branch)->firstWhere('id', $approverId);

        if ($approver === null || ! Hash::check((string) $pin, (string) $approver->pivot?->getAttribute('approval_pin'))) {
            RateLimiter::hit($key, self::LOCKED_SECONDS);

            throw ValidationException::withMessages(['pin' => __('The manager or PIN is not correct.')]);
        }

        RateLimiter::clear($key);

        return $approver;
    }
}
