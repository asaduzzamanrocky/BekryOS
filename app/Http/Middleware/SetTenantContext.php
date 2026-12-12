<?php

namespace App\Http\Middleware;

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

        $tenants = $user->tenants()->orderBy('tenants.id')->get();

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

        $branches = $user->branches()
            ->wherePivot('tenant_id', $tenant->getKey())
            ->where('branches.tenant_id', $tenant->getKey())
            ->orderBy('branches.id')
            ->get();

        abort_if($branches->isEmpty(), Response::HTTP_FORBIDDEN);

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
}
