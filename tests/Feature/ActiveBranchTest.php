<?php

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createTenantUserWithBranches(): array
{
    $tenant = Tenant::create([
        'name' => 'Branch Test Bakery',
        'currency_code' => 'BDT',
        'timezone' => 'Asia/Dhaka',
    ]);
    app(TenantContext::class)->set($tenant);

    $branches = collect([
        ['code' => 'BR01', 'name' => 'Barishal Sadar'],
        ['code' => 'BR02', 'name' => 'Dhaka Dhanmondi'],
    ])->map(fn (array $branch): Branch => Branch::create([
        ...$branch,
        'tenant_id' => $tenant->getKey(),
        'timezone' => 'Asia/Dhaka',
    ]));

    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $user->tenants()->attach($tenant, ['role' => 'owner']);

    foreach ($branches as $branch) {
        $user->branches()->attach($branch, ['tenant_id' => $tenant->getKey()]);
    }

    return [$tenant, $branches, $user];
}

it('switches only to a branch the user can access', function () {
    [, $branches, $user] = createTenantUserWithBranches();

    $this->actingAs($user)
        ->withSession(['active_branch_id' => $branches[0]->getKey()])
        ->from('/dashboard')
        ->put('/active-branch', ['branch_id' => $branches[1]->getKey()])
        ->assertRedirect('/dashboard')
        ->assertSessionHas('active_branch_id', $branches[1]->getKey());

    $this->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('activeBranch.id', $branches[1]->getKey()));
});

it('rejects a branch outside the user tenant access', function () {
    [, , $user] = createTenantUserWithBranches();
    $foreignTenant = Tenant::create([
        'name' => 'Foreign Bakery',
        'currency_code' => 'BDT',
        'timezone' => 'Asia/Dhaka',
    ]);
    app(TenantContext::class)->set($foreignTenant);
    $foreignBranch = Branch::create([
        'tenant_id' => $foreignTenant->getKey(),
        'code' => 'OT01',
        'name' => 'Foreign Branch',
        'timezone' => 'Asia/Dhaka',
    ]);

    $this->actingAs($user)
        ->put('/active-branch', ['branch_id' => $foreignBranch->getKey()])
        ->assertNotFound();
});

it('replaces an inaccessible branch stored in the session', function () {
    [, $branches, $user] = createTenantUserWithBranches();

    $this->actingAs($user)
        ->withSession(['active_branch_id' => 999999])
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('activeBranch.id', $branches[0]->getKey()))
        ->assertSessionHas('active_branch_id', $branches[0]->getKey());
});
