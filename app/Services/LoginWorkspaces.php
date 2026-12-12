<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Tenant;

/**
 * The sign-in options offered on the login page, before anyone is authenticated.
 */
class LoginWorkspaces
{
    public const ADMIN = 'admin';

    public const PATTERN = '/^(admin|branch:[1-9]\d{0,17})$/D';

    private ?Tenant $tenant = null;

    public function tenant(): ?Tenant
    {
        $tenantId = config('bakery.login_tenant_id');

        return $this->tenant ??= Tenant::query()
            ->when($tenantId, fn ($query) => $query->whereKey($tenantId))
            ->orderBy('id')
            ->first();
    }

    /**
     * @return list<array{value: string, label: string, name: string}>
     */
    public function options(): array
    {
        $shops = $this->tenant()?->branches()
            ->withoutGlobalScope('tenant')
            ->orderBy('id')
            ->get()
            ->values()
            ->map(fn (Branch $branch, int $index): array => [
                'value' => "branch:{$branch->getKey()}",
                'label' => __('Shop :number', ['number' => $index + 1]),
                'name' => $branch->name,
            ])
            ->all() ?? [];

        return [
            ['value' => self::ADMIN, 'label' => __('Admin'), 'name' => __('All shops')],
            ...$shops,
        ];
    }

    /**
     * Only names shops already listed on the login page, so a guessed branch id
     * never reveals another bakery's branch.
     */
    public function label(string $workspace): string
    {
        foreach ($this->options() as $option) {
            if ($option['value'] === $workspace) {
                return "{$option['label']} — {$option['name']}";
            }
        }

        return __('that shop');
    }

    public static function branchId(string $workspace): ?int
    {
        return preg_match('/^branch:(\d+)$/D', $workspace, $matches) === 1
            ? (int) $matches[1]
            : null;
    }
}
