<?php

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

function shopId(string $code): int
{
    return (int) DB::table('branches')->where('code', $code)->value('id');
}

function signIn(string $account, mixed $workspace): TestResponse
{
    return test()->from('/login')->post('/login', [
        'email' => "{$account}@bakeryos.test",
        'password' => 'password',
        'workspace' => $workspace,
    ]);
}

it('offers admin and the bakery branches from the database on the login page', function () {
    $this->get('/login')->assertInertia(fn ($page) => $page
        ->component('auth/login')
        ->where('bakery.name', 'Sweet Crumbs Bakery')
        ->has('workspaces', 3)
        ->where('workspaces.0.value', 'admin')
        ->where('workspaces.1', ['value' => 'branch:'.shopId('BR01'), 'label' => 'Shop 1', 'name' => 'Barishal Sadar'])
        ->where('workspaces.2', ['value' => 'branch:'.shopId('BR02'), 'label' => 'Shop 2', 'name' => 'Dhaka Dhanmondi']));
});

it('denies a user who lacks access to the chosen option', function (string $account, string $choice, string $message) {
    $workspace = $choice === 'admin' ? 'admin' : 'branch:'.shopId($choice);

    signIn($account, $workspace)
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['workspace' => $message])
        ->assertSessionMissing('active_branch_id');

    $this->assertGuest();
    $this->get('/pos')->assertRedirect('/login');
})->with([
    'cashier1 to shop 2' => ['cashier1', 'BR02', "You don't have access to Shop 2 — Dhaka Dhanmondi."],
    'cashier1 to admin' => ['cashier1', 'admin', "You don't have access to Admin."],
    'manager1 to shop 2' => ['manager1', 'BR02', "You don't have access to Shop 2 — Dhaka Dhanmondi."],
    'manager2 to shop 1' => ['manager2', 'BR01', "You don't have access to Shop 1 — Barishal Sadar."],
    'manager1 to admin' => ['manager1', 'admin', "You don't have access to Admin."],
]);

it('sends each user to the right page with the chosen branch active', function (string $account, string $code, string $path) {
    signIn($account, 'branch:'.shopId($code))
        ->assertRedirect($path)
        ->assertSessionHas('active_branch_id', shopId($code))
        ->assertSessionHas('all_branches', false);

    $this->assertAuthenticated();
})->with([
    'owner to shop 1' => ['owner', 'BR01', '/dashboard'],
    'owner to shop 2' => ['owner', 'BR02', '/dashboard'],
    'manager1' => ['manager1', 'BR01', '/dashboard'],
    'manager2' => ['manager2', 'BR02', '/dashboard'],
    'cashier1' => ['cashier1', 'BR01', '/pos'],
    'cashier2' => ['cashier2', 'BR02', '/pos'],
]);

it('opens the POS with a full page visit for an Inertia login', function () {
    $this->withHeaders(['X-Inertia' => 'true'])
        ->post('/login', [
            'email' => 'cashier1@bakeryos.test',
            'password' => 'password',
            'workspace' => 'branch:'.shopId('BR01'),
        ])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', '/pos');
});

it('lets the owner enter the all branches view', function () {
    signIn('owner', 'admin')
        ->assertRedirect('/dashboard')
        ->assertSessionHas('all_branches', true)
        ->assertSessionMissing('active_branch_id');

    $this->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page
        ->where('allBranches', true)
        ->where('activeBranch', null)
        ->where('canSwitchBranch', true));
    $this->get('/sales')->assertOk();
});

it('lets an owner choose a branch even without an explicit access row', function () {
    DB::table('user_branch_access')->where('branch_id', shopId('BR02'))->delete();

    signIn('owner', 'branch:'.shopId('BR02'))->assertRedirect('/dashboard');

    $this->get('/dashboard')->assertInertia(fn ($page) => $page
        ->where('activeBranch.id', shopId('BR02')));
});

it('denies a branch id that belongs to another bakery without naming it', function (string $account) {
    signIn($account, 'branch:'.shopId('OT01'))
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['workspace' => "You don't have access to that shop."]);

    $this->assertGuest();
})->with(['cashier1', 'owner']);

it('rejects unknown and malformed workspace values', function (mixed $workspace) {
    signIn('cashier1', $workspace)->assertSessionHasErrors('workspace');

    $this->assertGuest();
})->with([
    'unknown id' => ['branch:999999'],
    'zero' => ['branch:0'],
    'sql' => ['branch:1 OR 1=1'],
    'bare id' => ['1'],
    'array' => [['branch:1']],
    'trailing newline' => ["admin\nx"],
]);

it('does not reveal the workspace result when the password is wrong', function () {
    $this->post('/login', [
        'email' => 'cashier1@bakeryos.test',
        'password' => 'wrong',
        'workspace' => 'admin',
    ])->assertSessionHasErrors('email')->assertSessionDoesntHaveErrors('workspace');
});

it('asks for a shop when several are possible and none was requested', function () {
    $manager = User::query()->where('email', 'manager1@bakeryos.test')->firstOrFail();
    DB::table('user_branch_access')->insert([
        'tenant_id' => Tenant::query()->where('name', 'Sweet Crumbs Bakery')->value('id'),
        'branch_id' => shopId('BR02'),
        'user_id' => $manager->getKey(),
    ]);

    signIn('manager1', null)->assertSessionHasErrors('workspace');

    $this->assertGuest();
});

it('checks the workspace after the two factor challenge', function (string $code, bool $allowed) {
    User::query()->where('email', 'cashier1@bakeryos.test')->firstOrFail()->forceFill([
        'two_factor_secret' => encrypt('secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    signIn('cashier1', 'branch:'.shopId($code))->assertRedirect('/two-factor-challenge');
    $this->assertGuest();

    $response = $this->post('/two-factor-challenge', ['recovery_code' => 'recovery-code-1']);

    if ($allowed) {
        $response->assertRedirect('/pos')->assertSessionHas('active_branch_id', shopId($code));
        $this->assertAuthenticated();
    } else {
        $response->assertRedirect('/login')->assertSessionHasErrors('workspace');
        $this->assertGuest();
    }
})->with([
    'own shop' => ['BR01', true],
    'other shop' => ['BR02', false],
]);

it('only lets owners switch branch', function () {
    signIn('manager1', 'branch:'.shopId('BR01'));

    $this->put('/active-branch', ['branch_id' => shopId('BR02')])->assertForbidden();
    $this->put('/active-branch', ['branch_id' => null])->assertForbidden();
    $this->get('/dashboard')->assertInertia(fn ($page) => $page
        ->where('canSwitchBranch', false)
        ->where('activeBranch.id', shopId('BR01')));
});

it('switches the owner between one branch and all branches', function () {
    signIn('owner', 'branch:'.shopId('BR01'));

    $this->put('/active-branch', ['branch_id' => null])->assertSessionHas('all_branches', true);
    $this->get('/dashboard')->assertInertia(fn ($page) => $page->where('allBranches', true));

    $this->put('/active-branch', ['branch_id' => shopId('BR02')]);
    $this->get('/dashboard')->assertInertia(fn ($page) => $page
        ->where('allBranches', false)
        ->where('activeBranch.id', shopId('BR02')));
});

it('ignores an all branches session flag for anyone but an owner', function () {
    $manager = User::query()->where('email', 'manager1@bakeryos.test')->firstOrFail();

    $this->actingAs($manager)
        ->withSession(['all_branches' => true])
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page
            ->where('allBranches', false)
            ->where('activeBranch.id', shopId('BR01')));
});

it('restores the chosen branch for a remembered user with a fresh session', function () {
    $owner = User::query()->where('email', 'owner@bakeryos.test')->firstOrFail();

    $this->actingAs($owner)
        ->withCookie('bakery_workspace', 'branch:'.shopId('BR02'))
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('activeBranch.id', shopId('BR02')));
});

it('requires a single shop for the POS', function () {
    signIn('owner', 'admin');

    $this->get('/pos')->assertRedirect('/dashboard');
    $this->withHeader('Referer', config('app.url'))
        ->getJson('/api/v1/pos/catalog')
        ->assertConflict();
});

it('gives an owner of another bakery only their own bakery', function () {
    $other = Tenant::query()->where('name', 'Other Bakery')->firstOrFail();
    $user = User::factory()->create(['email' => 'other@bakeryos.test']);
    $user->tenants()->attach($other, ['role' => 'owner']);

    signIn('other', 'branch:'.shopId('BR01'))->assertSessionHasErrors('workspace');
    $this->assertGuest();

    signIn('other', 'admin')->assertRedirect('/dashboard')
        ->assertSessionHas('active_tenant_id', $other->getKey());

    app(TenantContext::class)->set($other);
    expect($user->accessibleBranches($other)->pluck('id')->all())
        ->toBe(Branch::query()->pluck('id')->all());
});

it('applies the same workspace check to passkey sign-in', function (string $code, bool $allowed) {
    $cashier = User::query()->where('email', 'cashier1@bakeryos.test')->firstOrFail();
    Auth::guard('web')->login($cashier);

    $request = Request::create('/passkeys/login?workspace=branch:'.shopId($code), 'POST', server: [
        'HTTP_ACCEPT' => 'application/json',
    ]);
    $request->setLaravelSession(app('session.store'));
    $request->setUserResolver(fn () => $cashier);
    $request->setRouteResolver(fn () => Route::getRoutes()->getByName('passkey.login'));

    $respond = fn () => app(PasskeyLoginResponse::class)->toResponse($request);

    if ($allowed) {
        expect($respond()->getData(true)['redirect'])->toBe('/pos');
        $this->assertAuthenticated();
    } else {
        expect($respond)->toThrow(ValidationException::class);
        $this->assertGuest();
    }
})->with([
    'own shop' => ['BR01', true],
    'other shop' => ['BR02', false],
]);
