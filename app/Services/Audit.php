<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use BackedEnum;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Writes the audit log. Seeders, commands and jobs act for nobody, so they leave no rows. */
class Audit
{
    public function __construct(private readonly TenantContext $context) {}

    /**
     * @param  array<string, array{0: mixed, 1: mixed}|null>  $changes  Field => [old, new], or null for a secret.
     */
    public function record(
        AuditAction $action,
        ?string $subject = null,
        array $changes = [],
        ?int $branchId = null,
        ?User $by = null,
    ): void {
        $user = $by ?? Auth::user();

        if (! $user instanceof User || $this->context->tenant() === null) {
            return;
        }

        AuditLog::create([
            'branch_id' => $branchId,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'action' => $action,
            'subject' => $subject === null ? null : Str::limit($subject, 250),
            'changes' => $this->differences($changes) ?: null,
        ]);
    }

    /**
     * Only what differs. Lists and nested settings become one row for each value inside.
     *
     * @param  array<string, array{0: mixed, 1: mixed}|null>  $changes
     * @return array<string, array{old: scalar|null, new: scalar|null}|null>
     */
    private function differences(array $changes): array
    {
        $result = [];

        foreach ($changes as $field => $pair) {
            if ($pair === null) {
                $result[$field] = null;

                continue;
            }

            [$old, $new] = [$this->flatten($field, $pair[0]), $this->flatten($field, $pair[1])];

            foreach (array_keys($old + $new) as $key) {
                $before = $old[$key] ?? null;
                $after = $new[$key] ?? null;

                if ($before !== $after) {
                    $result[$key] = ['old' => $before, 'new' => $after];
                }
            }
        }

        return $result;
    }

    /** @return array<string, scalar|null> */
    private function flatten(string $field, mixed $value): array
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        if (is_array($value)) {
            return array_map($this->scalar(...), Arr::dot([$field => $value]));
        }

        return [$field => $this->scalar($value)];
    }

    private function scalar(mixed $value): string|int|float|bool|null
    {
        return match (true) {
            is_string($value) => $value === '' ? null : Str::limit($value, 200),
            is_scalar($value) => $value,
            default => null,
        };
    }
}
