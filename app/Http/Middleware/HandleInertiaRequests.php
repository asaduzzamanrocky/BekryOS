<?php

namespace App\Http\Middleware;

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
            'branches' => $request->user() && $tenant
                ? $request->user()->branches()
                    ->wherePivot('tenant_id', $tenant->getKey())
                    ->where('branches.tenant_id', $tenant->getKey())
                    ->orderBy('branches.name')
                    ->get(['branches.id', 'branches.name', 'branches.code'])
                : [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
