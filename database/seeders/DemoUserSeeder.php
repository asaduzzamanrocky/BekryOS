<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Demo accounts with a well-known password. Never runs outside local and testing.
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $tenant = Tenant::query()->where('name', 'Sweet Crumbs Bakery')->firstOrFail();
        $branches = $tenant->branches()->withoutGlobalScope('tenant')->pluck('id', 'code');

        $demoUsers = [
            ['owner@bakeryos.test', 'Sweet Crumbs Owner', 'Owner', ['BR01', 'BR02']],
            ['manager1@bakeryos.test', 'Shop 1 Manager', 'Manager', ['BR01']],
            ['cashier1@bakeryos.test', 'Shop 1 Cashier', 'Cashier', ['BR01']],
            ['manager2@bakeryos.test', 'Shop 2 Manager', 'Manager', ['BR02']],
            ['cashier2@bakeryos.test', 'Shop 2 Cashier', 'Cashier', ['BR02']],
        ];

        setPermissionsTeamId($tenant->getKey());

        foreach ($demoUsers as [$email, $name, $role, $branchCodes]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make('password')],
            );
            $user->forceFill(['email_verified_at' => now()])->save();

            $user->tenants()->syncWithoutDetaching([
                $tenant->getKey() => ['role' => strtolower($role)],
            ]);
            $user->branches()->withoutGlobalScope('tenant')->syncWithPivotValues(
                $branches->only($branchCodes)->values()->all(),
                ['tenant_id' => $tenant->getKey()],
            );
            $user->syncRoles([Role::findOrCreate($role, 'web')]);
        }

        setPermissionsTeamId(null);
    }
}
