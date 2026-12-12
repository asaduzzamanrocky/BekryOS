<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $context = app(TenantContext::class);

        $tenants = [
            [
                'name' => 'Sweet Crumbs Bakery',
                'branches' => [
                    ['code' => 'BR01', 'name' => 'Barishal Sadar'],
                    ['code' => 'BR02', 'name' => 'Dhaka Dhanmondi'],
                ],
            ],
            [
                'name' => 'Other Bakery',
                'branches' => [
                    ['code' => 'OT01', 'name' => 'Other Bakery Branch'],
                ],
            ],
        ];

        foreach ($tenants as $tenantData) {
            $tenant = Tenant::updateOrCreate(
                ['name' => $tenantData['name']],
                ['currency_code' => 'BDT', 'timezone' => 'Asia/Dhaka'],
            );
            $context->set($tenant);

            foreach ($tenantData['branches'] as $branchData) {
                Branch::updateOrCreate(
                    ['tenant_id' => $tenant->getKey(), 'code' => $branchData['code']],
                    ['name' => $branchData['name'], 'timezone' => 'Asia/Dhaka'],
                );
            }

            setPermissionsTeamId($tenant->getKey());

            foreach (['Owner', 'Manager', 'Cashier'] as $roleName) {
                Role::findOrCreate($roleName, 'web');
            }
        }

        $tenant = Tenant::query()->where('name', 'Sweet Crumbs Bakery')->firstOrFail();
        $context->set($tenant);
        $branches = $tenant->branches()->get();
        $owner = User::updateOrCreate(
            ['email' => 'owner@bakeryos.test'],
            [
                'name' => 'Sweet Crumbs Owner',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $owner->tenants()->syncWithoutDetaching([
            $tenant->getKey() => ['role' => 'owner'],
        ]);

        foreach ($branches as $branch) {
            $owner->branches()->syncWithoutDetaching([
                $branch->getKey() => ['tenant_id' => $tenant->getKey()],
            ]);
        }

        setPermissionsTeamId($tenant->getKey());
        $owner->assignRole(Role::findOrCreate('Owner', 'web'));
        setPermissionsTeamId(null);
        $context->clear();
    }
}
