<?php

namespace App\Http\Middleware;

use App\Services\Branding;
use App\Services\TenantContext;
use App\Support\Display;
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
        $branding = app(Branding::class);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => app()->getLocale(),
            'banglaDigits' => Display::current()->banglaDigits,
            // Read once when the app starts. Changing language starts it again.
            ...($request->inertia() ? [] : ['translations' => (object) Display::messages()]),
            'can' => [
                'manageBusiness' => $request->user()?->can('manage-business') ?? false,
                'manageBranches' => $request->user()?->can('manage-branches') ?? false,
                'manageCatalog' => $request->user()?->can('manage-catalog') ?? false,
                'viewReports' => $request->user()?->can('view-reports') ?? false,
                'usePos' => $request->user()?->can('use-pos') ?? false,
            ],
            'preferences' => $request->user()?->preferences->only([
                'theme', 'sound_enabled', 'sound_volume', 'bangla_digits',
            ]),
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
            // Also shown on the signed-out pages, where there is no tenant context yet.
            'bakery' => [
                'name' => $branding->name(),
                'logo' => $branding->logoUrl(),
                'initials' => $branding->initials(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
