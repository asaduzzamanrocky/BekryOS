<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Branding;
use App\Services\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        $this->configureDefaults();
        $this->configureGates();

        View::composer(['app', 'pos'], fn ($view) => $view->with('favicon', app(Branding::class)->faviconUrl()));
    }

    /**
     * Roles live in `tenant_users.role`. Branch-level checks are in BranchPolicy.
     */
    protected function configureGates(): void
    {
        $admin = function (User $user): bool {
            $tenant = app(TenantContext::class)->tenant();

            return $tenant !== null && $user->isAdminOf($tenant);
        };
        $manager = function (User $user): bool {
            $tenant = app(TenantContext::class)->tenant();

            return $tenant !== null && $user->managesIn($tenant);
        };

        Gate::define('manage-business', $admin);
        Gate::define('manage-branches', $manager);
        Gate::define('manage-catalog', $manager);
        Gate::define('view-reports', $manager);
        Gate::define('use-pos', function (User $user): bool {
            $tenant = app(TenantContext::class)->tenant();

            return $tenant !== null && $user->roleIn($tenant) !== null;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
