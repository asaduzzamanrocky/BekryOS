<?php

namespace App\Models\Concerns;

/**
 * API keys and passwords in one encrypted column. Only `credentialHints()` may
 * leave the server.
 *
 * @property array<string, string>|null $credentials
 */
trait HasCredentials
{
    public function initializeHasCredentials(): void
    {
        $this->mergeCasts(['credentials' => 'encrypted:array']);
        $this->makeHidden('credentials');
    }

    /**
     * Stores the filled-in fields and keeps what is already saved for the rest.
     *
     * @param  array<string, string|null>  $values
     */
    public function mergeCredentials(array $values): static
    {
        $filled = array_filter($values, fn (?string $value): bool => $value !== null && $value !== '');

        if ($filled !== []) {
            $this->credentials = [...($this->credentials ?? []), ...$filled];
        }

        return $this;
    }

    public function credential(string $field): ?string
    {
        return $this->credentials[$field] ?? null;
    }

    /**
     * What the browser may know about each saved value: that it exists and how it ends.
     *
     * @param  list<string>  $fields
     * @return array<string, string|null>
     */
    public function credentialHints(array $fields): array
    {
        $hints = [];

        foreach ($fields as $field) {
            $value = $this->credential($field);
            // The end of a short value would give away too much of it.
            $hints[$field] = $value === null ? null : '••••'.(mb_strlen($value) >= 12 ? mb_substr($value, -4) : '');
        }

        return $hints;
    }

    /** @param  list<string>  $fields */
    public function hasCredentials(array $fields): bool
    {
        return ! in_array(null, $this->credentialHints($fields), true);
    }
}
