<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $tenant = Tenant::create([
            'name' => 'Dashboard Test Bakery',
            'currency_code' => 'BDT',
            'timezone' => 'Asia/Dhaka',
        ]);
        app(TenantContext::class)->set($tenant);
        $branch = Branch::create([
            'code' => 'DB01',
            'name' => 'Dashboard Test Branch',
            'timezone' => 'Asia/Dhaka',
        ]);
        $user = User::factory()->create();
        $user->tenants()->attach($tenant, ['role' => 'owner']);
        $user->branches()->attach($branch, ['tenant_id' => $tenant->getKey()]);
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_authenticated_users_without_a_tenant_cannot_visit_the_dashboard()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertForbidden();
    }
}
