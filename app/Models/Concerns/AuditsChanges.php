<?php

namespace App\Models\Concerns;

use App\Enums\AuditAction;
use App\Services\Audit;

/** For settings: every change made through the model is written to the audit log. */
trait AuditsChanges
{
    /** What the row is called in the log: a kind such as "Delivery zone", and its own name if it has one. */
    abstract protected function auditSubject(): string;

    public static function bootAuditsChanges(): void
    {
        static::created(function (self $model): void {
            $defaults = $model->newInstance();
            $changes = $model->auditChanges(
                array_keys($model->getAttributes()),
                fn (string $field): mixed => $defaults->getAttribute($field),
            );

            if ($model->auditsAsList()) {
                $model->audit(AuditAction::SettingsAdded, $changes);
            } elseif ($changes !== []) {
                $model->audit(AuditAction::SettingsChanged, $changes);
            }
        });

        static::updated(function (self $model): void {
            $changes = $model->auditChanges(
                array_keys($model->getChanges()),
                fn (string $field): mixed => $model->getOriginal($field),
            );

            if ($changes !== []) {
                $model->audit(AuditAction::SettingsChanged, $changes);
            }
        });

        static::deleted(fn (self $model) => $model->audit(AuditAction::SettingsRemoved, []));
    }

    /** Whether people add and remove these rows, instead of there being just one. */
    protected function auditsAsList(): bool
    {
        return false;
    }

    /**
     * @param  list<string>  $fields
     * @param  callable(string): mixed  $old
     * @return array<string, array{0: mixed, 1: mixed}|null>
     */
    private function auditChanges(array $fields, callable $old): array
    {
        $changes = [];

        foreach (array_diff($fields, ['id', 'tenant_id', 'branch_id', 'created_at', 'updated_at', 'logo_path', 'favicon_path']) as $field) {
            // Hidden means secret: the log says that it changed and nothing more.
            if (in_array($field, $this->getHidden(), true)) {
                $changes[$field] = null;
            } elseif ($old($field) != $this->getAttribute($field) || is_array($this->getAttribute($field))) {
                $changes[$field] = [$old($field), $this->getAttribute($field)];
            }
        }

        if (in_array('logo_path', $fields, true)) {
            $changes['logo'] = null;
        }

        return $changes;
    }

    /** @param  array<string, array{0: mixed, 1: mixed}|null>  $changes */
    private function audit(AuditAction $action, array $changes): void
    {
        $branchId = $this->getAttribute('branch_id');

        app(Audit::class)->record($action, $this->auditSubject(), $changes, is_numeric($branchId) ? (int) $branchId : null);
    }
}
