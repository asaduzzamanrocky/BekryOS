<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $tenant_id
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $bin_number
 * @property string|null $logo_path
 * @property string|null $favicon_path
 * @property string $vat_rate
 * @property bool $prices_include_vat
 */
class TenantSetting extends Model
{
    use AuditsChanges, BelongsToTenant;

    protected $fillable = [
        'phone',
        'email',
        'address',
        'bin_number',
        'logo_path',
        'favicon_path',
        'vat_rate',
        'prices_include_vat',
    ];

    protected $attributes = [
        'vat_rate' => '0.00',
        'prices_include_vat' => true,
    ];

    protected function casts(): array
    {
        return [
            'vat_rate' => 'decimal:2',
            'prices_include_vat' => 'boolean',
        ];
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path === null ? null : Storage::disk('public')->url($this->logo_path);
    }

    public function faviconUrl(): ?string
    {
        return $this->favicon_path === null ? null : Storage::disk('public')->url($this->favicon_path);
    }

    protected function auditSubject(): string
    {
        return 'Business';
    }
}
