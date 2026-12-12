<?php

use App\Actions\Cash\OpenShift;
use App\Models\Branch;
use App\Models\CashShift;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function demoUser(string $name): User
{
    return User::query()->where('email', "{$name}@bakeryos.test")->firstOrFail();
}

function demoBranch(string $code): Branch
{
    return Branch::query()->withoutGlobalScope('tenant')->where('code', $code)->firstOrFail();
}

function demoTenant(): Tenant
{
    return Tenant::query()->where('name', 'Sweet Crumbs Bakery')->firstOrFail();
}

/** Sales need an open shift, so most POS tests start with this. */
function openCash(User $user, Branch $branch, int $openingPaisa = 0): CashShift
{
    $context = app(TenantContext::class);
    $context->set($branch->tenant, $branch);

    return app(OpenShift::class)->handle($user, (int) $branch->registers()->min('id'), $openingPaisa);
}
