<?php

namespace App\Models;

use App\Enums\SmsDriver;
use App\Enums\SmsTemplate;
use App\Models\Concerns\AuditsChanges;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasCredentials;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * One SMS account for the whole bakery.
 *
 * @property bool $is_enabled
 * @property SmsDriver $driver
 * @property string|null $sender_id
 * @property string $language
 * @property string|null $owner_phone
 * @property string $summary_time
 * @property CarbonImmutable|null $last_summary_on
 * @property array<string, array{enabled?: bool, en?: string, bn?: string}>|null $templates
 */
class SmsSetting extends Model
{
    use AuditsChanges, BelongsToTenant, HasCredentials;

    protected $fillable = ['is_enabled', 'driver', 'sender_id', 'language', 'owner_phone', 'summary_time', 'templates'];

    protected $attributes = [
        'is_enabled' => false,
        'driver' => 'log',
        'language' => 'en',
        'summary_time' => '21:00',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'driver' => SmsDriver::class,
            'last_summary_on' => 'immutable_date',
            'templates' => 'array',
        ];
    }

    /** @return array{enabled: bool, en: string, bn: string} */
    public function template(SmsTemplate $template): array
    {
        $stored = $this->templates[$template->value] ?? [];

        return [
            'enabled' => $stored['enabled'] ?? true,
            'en' => $stored['en'] ?? $template->defaultBody('en'),
            'bn' => $stored['bn'] ?? $template->defaultBody('bn'),
        ];
    }

    public function sends(SmsTemplate $template): bool
    {
        return $this->is_enabled && $this->template($template)['enabled'];
    }

    protected function auditSubject(): string
    {
        return 'SMS';
    }
}
