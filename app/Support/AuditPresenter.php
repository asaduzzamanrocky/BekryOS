<?php

namespace App\Support;

use App\Enums\DeliveryDriver;
use App\Enums\SmsDriver;
use App\Models\AuditLog;

/** Turns stored audit rows into what the owner reads, in their language. */
final class AuditPresenter
{
    /** Stored field => English name, which is also its translation key. */
    public const FIELDS = [
        'address' => 'Address',
        'amount' => 'Amount',
        'approved_by' => 'Approved by',
        'bin_number' => 'BIN / VAT registration number',
        'branches' => 'Branches',
        'cash_out_limit' => 'Cash out limit',
        'charge' => 'Delivery charge',
        'code' => 'Code',
        'counted_cash' => 'Counted cash',
        'credentials' => 'API details',
        'currency_code' => 'Currency',
        'difference' => 'Difference',
        'driver' => 'Provider',
        'email' => 'Email address',
        'expected_cash' => 'Expected cash',
        'is_active' => 'Active',
        'is_enabled' => 'Switched on',
        'language' => 'Message language',
        'logo' => 'Logo',
        'name' => 'Name',
        'opening_cash' => 'Opening cash',
        'opening_hours' => 'Opening hours',
        'owner_phone' => 'Owner’s phone',
        'paper_width' => 'Paper width',
        'password' => 'Password',
        'payment_methods' => 'Payment methods',
        'phone' => 'Phone number',
        'price' => 'Price',
        'prices_include_vat' => 'Prices include VAT',
        'receipt_footer' => 'Footer message',
        'receipt_header' => 'Header message',
        'receipt_language' => 'Receipt language',
        'role' => 'Role',
        'sender_id' => 'Sender ID',
        'show_logo' => 'Show the logo',
        'show_vat' => 'Show the VAT line',
        'summary_time' => 'Send the summary at',
        'templates' => 'Messages',
        'timezone' => 'Timezone',
        'vat_rate' => 'VAT rate',
    ];

    /** What comes before the colon in a subject. */
    public const SUBJECTS = ['Branch', 'Business', 'Delivery partner', 'Delivery zone', 'Register', 'SMS'];

    private const MONEY = ['amount', 'cash_out_limit', 'charge', 'counted_cash', 'difference', 'expected_cash', 'opening_cash', 'price'];

    public function __construct(
        private readonly Display $display,
        private readonly string $currencyCode,
        private readonly string $timezone,
    ) {}

    /** @return array<string, mixed> */
    public function row(AuditLog $log): array
    {
        return [
            'id' => $log->id,
            'time' => $this->display->dateTime($log->created_at, $this->timezone),
            'user' => $log->user_name,
            'action' => __($log->action->text()),
            'subject' => $this->subject($log),
            'branch' => $log->branch?->name,
            'changes' => collect($log->changes ?? [])
                ->map(fn (?array $change, string $field): array => [
                    'field' => $this->field($field),
                    'secret' => $change === null,
                    'old' => $this->value($field, $change['old'] ?? null),
                    'new' => $this->value($field, $change['new'] ?? null),
                ])
                ->values()
                ->all(),
        ];
    }

    /** Only settings have a kind to translate. Elsewhere the subject is a name or someone's own words. */
    private function subject(AuditLog $log): ?string
    {
        if ($log->subject === null || $log->action->group() !== 'settings') {
            return $log->subject;
        }

        [$kind, $name] = array_pad(explode(': ', $log->subject, 2), 2, null);

        return __($kind).($name === null ? '' : ": {$name}");
    }

    /** "payment_methods.bkash.enabled" => "Payment methods · bkash · enabled". */
    private function field(string $field): string
    {
        $parts = explode('.', $field);
        $parts[0] = __(self::FIELDS[$parts[0]] ?? $parts[0]);

        return str_replace('_', ' ', implode(' · ', $parts));
    }

    private function value(string $field, string|int|float|bool|null $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? __('Yes') : __('No');
        }

        if (! is_string($value)) {
            return $this->display->digits($value);
        }

        $driver = SmsDriver::tryFrom($value) ?? DeliveryDriver::tryFrom($value);

        return match (true) {
            in_array($field, self::MONEY, true) => $this->display->money($value, $this->currencyCode),
            $field === 'driver' && $driver !== null => __($driver->text()),
            $field === 'role' => (string) __(ucfirst($value)),
            in_array($field, ['language', 'receipt_language'], true) => match ($value) {
                'en' => 'English',
                'bn' => 'বাংলা',
                default => (string) __('Both languages'),
            },
            default => $value,
        };
    }
}
