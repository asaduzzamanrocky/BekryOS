<?php

namespace App\Http\Middleware;

use App\Actions\Auth\EnterWorkspace;
use App\Services\LoginWorkspaces;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(TenantContext::class);
        $context->clear();

        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $tenants = $user->activeTenants()->orderBy('tenants.id')->get();

        if ($tenants->isEmpty()) {
            abort_if(
                $request->routeIs(
                    'active-branch.update',
                    'categories.*',
                    'dashboard',
                    'pos',
                    'pos.receipt.show',
                    'products.*',
                    'sales.index',
                    'api.v1.pos.*',
                ),
                Response::HTTP_FORBIDDEN,
            );

            return $next($request);
        }

        $activeTenantId = $request->hasSession()
            ? $request->session()->get('active_tenant_id')
            : null;
        $tenant = $tenants->firstWhere('id', $activeTenantId) ?? $tenants->firstOrFail();

        if ($request->hasSession() && (int) $activeTenantId !== (int) $tenant->getKey()) {
            $request->session()->put('active_tenant_id', $tenant->getKey());
        }

        $context->set($tenant);

        $branches = $user->accessibleBranches($tenant);

        abort_if($branches->isEmpty(), Response::HTTP_FORBIDDEN);

        if ($request->hasSession()) {
            $this->restoreWorkspace($request);

            if ($request->session()->get('all_branches') === true && $user->isAdminOf($tenant)) {
                $context->setAllBranches($tenant, $branches);
                app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());

                return $next($request);
            }
        }

        $activeBranchId = $request->hasSession()
            ? $request->session()->get('active_branch_id')
            : null;
        $branch = $branches->firstWhere('id', $activeBranchId) ?? $branches->firstOrFail();

        if ($request->hasSession() && (int) $activeBranchId !== (int) $branch->getKey()) {
            $request->session()->put('active_branch_id', $branch->getKey());
        }

        $context->set($tenant, $branch);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());

        return $next($request);
    }

    /**
     * "Remember me" starts a new session without going through the login page.
     * Reapply the last chosen workspace so that nobody silently lands in another
     * shop. The access checks in handle() still apply to the restored value.
     */
    private function restoreWorkspace(Request $request): void
    {
        $session = $request->session();

        if ($session->has('active_branch_id') || $session->has('all_branches')) {
            return;
        }

        $workspace = $request->cookie(EnterWorkspace::COOKIE);

        if (is_string($workspace)) {
            $session->put([
                'active_branch_id' => LoginWorkspaces::branchId($workspace),
                'all_branches' => $workspace === LoginWorkspaces::ADMIN,
            ]);
        }
    }
}
