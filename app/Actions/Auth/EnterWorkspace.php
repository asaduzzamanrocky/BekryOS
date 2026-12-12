<?php

namespace App\Actions\Auth;

use App\Enums\AuditAction;
use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit;
use App\Services\LoginWorkspaces;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;

/**
 * Decides where a freshly authenticated user lands. The workspace picked on the
 * login page is only a request: it is checked here against the user's own role
 * and branch access, and the user is logged out when it is not allowed.
 */
class EnterWorkspace
{
    public const COOKIE = 'bakery_workspace';

    public function __construct(
        private TenantContext $context,
        private LoginWorkspaces $workspaces,
        private Audit $audit,
    ) {}

    /**
     * @return string The path to send the user to.
     *
     * @throws ValidationException
     */
    public function handle(Request $request, User $user, ?string $workspace): string
    {
        $tenants = $user->activeTenants()->orderBy('tenants.id')->get();

        if ($tenants->isEmpty() && $user->tenants()->exists()) {
            $this->deny($request, __('Your account is inactive. Ask the bakery owner for access.'));
        }

        // Accounts that do not belong to a bakery yet have no workspace to enter.
        if ($tenants->isEmpty() && $workspace === null) {
            return route('dashboard', absolute: false);
        }

        if ($workspace === LoginWorkspaces::ADMIN) {
            $tenant = $tenants->first(fn (Tenant $tenant): bool => $user->isAdminOf($tenant));

            return $tenant === null
                ? $this->deny($request, __("You don't have access to :shop.", ['shop' => __('Admin')]))
                : $this->enter($request, $user, $tenant, null);
        }

        foreach ($tenants as $tenant) {
            $this->context->set($tenant);
            $branches = $user->accessibleBranches($tenant);

            if ($workspace === null) {
                if ($user->isAdminOf($tenant)) {
                    return $this->enter($request, $user, $tenant, null);
                }

                if ($branches->count() === 1) {
                    return $this->enter($request, $user, $tenant, $branches->first());
                }

                continue;
            }

            $branch = $branches->firstWhere('id', LoginWorkspaces::branchId($workspace));

            if ($branch !== null) {
                return $this->enter($request, $user, $tenant, $branch);
            }
        }

        return $this->deny($request, $workspace === null
            ? __('Choose the shop you want to sign in to.')
            : __("You don't have access to :shop.", ['shop' => $this->workspaces->label($workspace)]));
    }

    /**
     * Makes a branch, or all branches when null, the active view. Callers must
     * have checked access already.
     */
    public function activate(Request $request, Tenant $tenant, ?Branch $branch): void
    {
        $request->session()->put([
            'active_tenant_id' => $tenant->getKey(),
            'active_branch_id' => $branch?->getKey(),
            'all_branches' => $branch === null,
        ]);

        Cookie::queue(Cookie::forever(
            self::COOKIE,
            $branch === null ? LoginWorkspaces::ADMIN : "branch:{$branch->getKey()}",
        ));
    }

    private function enter(Request $request, User $user, Tenant $tenant, ?Branch $branch): string
    {
        $request->session()->forget('url.intended');
        $this->activate($request, $tenant, $branch);
        $this->context->set($tenant, $branch);
        $this->audit->record(AuditAction::SignedIn, branchId: $branch?->id, by: $user);

        return $user->roleIn($tenant) === 'cashier'
            ? route('pos', absolute: false)
            : route('dashboard', absolute: false);
    }

    /**
     * @throws ValidationException
     */
    private function deny(Request $request, string $message): never
    {
        $this->context->clear();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        throw ValidationException::withMessages(['workspace' => $message])
            ->redirectTo(route('login'));
    }
}
