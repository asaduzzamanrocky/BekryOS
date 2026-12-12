<?php

namespace App\Actions\Staff;

use App\Enums\AuditAction;
use App\Enums\StaffRole;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class SaveStaffMember
{
    public function __construct(private readonly Audit $audit) {}

    /**
     * Callers must have validated the branch ids against the bakery.
     *
     * @param  array{name: string, email: string, role: string, branch_ids: list<int>, is_active: bool, password: string|null}  $data
     */
    public function handle(?User $member, array $data, Tenant $tenant): User
    {
        return DB::transaction(function () use ($member, $data, $tenant): User {
            $before = $member === null ? null : $this->facts($member, $tenant);
            $member ??= new User;
            $member->fill(['name' => $data['name'], 'email' => $data['email']]);

            if ($data['password'] !== null) {
                $member->password = $data['password'];
                $member->setRememberToken(Str::random(60));
            }

            // The owner vouches for the address, so no verification email is needed.
            $member->forceFill(['email_verified_at' => $member->email_verified_at ?? now()])->save();

            $member->tenants()->syncWithoutDetaching([$tenant->getKey() => [
                'role' => $data['role'],
                'is_active' => $data['is_active'],
            ]]);
            $this->syncBranches($member, $tenant, $data['branch_ids']);
            $this->syncRole($member, $tenant, StaffRole::from($data['role']));

            $after = $this->facts($member, $tenant);
            $changes = [];

            foreach ($after as $field => $value) {
                $changes[$field] = [$before[$field] ?? null, $value];
            }

            if ($before !== null && $data['password'] !== null) {
                $changes['password'] = null;
            }

            if ($before !== $after || array_key_exists('password', $changes)) {
                $this->audit->record($before === null ? AuditAction::StaffAdded : AuditAction::StaffChanged, $member->name, $changes);
            }

            if ($data['password'] !== null || ! $data['is_active']) {
                $this->endSessions($member);
            }

            return $member;
        });
    }

    public function remove(User $member, Tenant $tenant): void
    {
        DB::transaction(function () use ($member, $tenant): void {
            $this->syncBranches($member, $tenant, []);
            $member->tenants()->detach($tenant->getKey());
            $this->syncRole($member, $tenant, null);
            $this->endSessions($member);
            $this->audit->record(AuditAction::StaffRemoved, $member->name);
        });
    }

    /**
     * What the audit log compares.
     *
     * @return array<string, string|bool>
     */
    private function facts(User $member, Tenant $tenant): array
    {
        $membership = $tenant->users()->whereKey($member->getKey())->firstOrFail();

        return [
            'name' => $membership->name,
            'email' => $membership->email,
            'role' => (string) $membership->pivot->getAttribute('role'),
            'is_active' => (bool) $membership->pivot->getAttribute('is_active'),
            'branches' => $membership->branches()
                ->wherePivot('tenant_id', $tenant->getKey())
                ->orderBy('branches.name')
                ->pluck('branches.name')
                ->implode(', '),
        ];
    }

    /**
     * Branch access in other bakeries is left alone.
     *
     * @param  list<int>  $branchIds
     */
    private function syncBranches(User $member, Tenant $tenant, array $branchIds): void
    {
        DB::table('user_branch_access')
            ->where('tenant_id', $tenant->getKey())
            ->where('user_id', $member->getKey())
            ->delete();
        $member->branches()->attach(array_fill_keys($branchIds, ['tenant_id' => $tenant->getKey()]));
    }

    private function syncRole(User $member, Tenant $tenant, ?StaffRole $role): void
    {
        $previous = getPermissionsTeamId();
        setPermissionsTeamId($tenant->getKey());
        $member->unsetRelation('roles');
        $member->syncRoles($role === null ? [] : [Role::findOrCreate(ucfirst($role->value), 'web')]);
        setPermissionsTeamId($previous);
    }

    private function endSessions(User $member): void
    {
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table'))->where('user_id', $member->getKey())->delete();
        }
    }
}
