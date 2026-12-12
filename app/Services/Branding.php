<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantSetting;
use Illuminate\Support\Str;

/**
 * The bakery's name and logo for the current page: the signed-in bakery, or the
 * login page's bakery for guests. Initials stand in until a logo is uploaded.
 */
class Branding
{
    public function __construct(
        private TenantContext $context,
        private LoginWorkspaces $workspaces,
    ) {}

    public function name(): ?string
    {
        return $this->tenant()?->name;
    }

    public function logoUrl(): ?string
    {
        return $this->settings()?->logoUrl();
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/u', trim($this->name() ?? (string) config('app.name')), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return Str::upper(implode('', array_map(
            fn (string $word): string => (string) grapheme_substr($word, 0, 1),
            array_slice($words, 0, 2),
        )));
    }

    public function faviconUrl(): string
    {
        $initials = e($this->initials());

        return $this->settings()?->faviconUrl() ?? 'data:image/svg+xml,'.rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#5b3a29"/>'
            .'<text x="32" y="42" font-family="Arial,sans-serif" font-size="28" font-weight="700" fill="#fff" text-anchor="middle">'
            .$initials.'</text></svg>',
        );
    }

    private function tenant(): ?Tenant
    {
        return $this->context->tenant() ?? $this->workspaces->tenant();
    }

    private function settings(): ?TenantSetting
    {
        return $this->tenant()?->settings()->withoutGlobalScope('tenant')->first();
    }
}
