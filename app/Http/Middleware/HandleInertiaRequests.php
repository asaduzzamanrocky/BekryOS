<?php

namespace App\Http\Middleware;

use App\Services\LoginWorkspaces;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $context = app(TenantContext::class);
        $tenant = $context->tenant();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'tenant' => $tenant?->only(['id', 'name', 'currency_code']),
            'activeBranch' => $context->branch()?->only(['id', 'name', 'code']),
            'allBranches' => $context->viewsAllBranches(),
            'canSwitchBranch' => $tenant !== null && $request->user()?->isAdminOf($tenant),
            'branches' => $request->user() && $tenant
                ? $request->user()->accessibleBranches($tenant)
                    ->map->only(['id', 'name', 'code'])
                    ->values()
                : [],
            // Shown on the signed-out pages, where there is no tenant context yet.
            'bakeryName' => $tenant === null
                ? app(LoginWorkspaces::class)->tenant()?->name
                : $tenant->name,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
