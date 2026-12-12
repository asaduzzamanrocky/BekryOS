<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $opening_hours
 * @property string|null $receipt_header
 * @property string|null $receipt_footer
 * @property int $paper_width
 * @property string $receipt_language
 * @property bool $show_logo
 * @property bool $show_vat
 * @property array<string, array{enabled?: bool, number?: string|null, account_type?: string|null}>|null $payment_methods
 */
class BranchSetting extends Model
{
    use BelongsToTenant;

    public const PAPER_WIDTHS = [80, 58];

    public const RECEIPT_LANGUAGES = ['en', 'bn', 'both'];

    protected $fillable = [
        'branch_id',
        'address',
        'phone',
        'opening_hours',
        'receipt_header',
        'receipt_footer',
        'paper_width',
        'receipt_language',
        'show_logo',
        'show_vat',
        'payment_methods',
    ];

    protected $attributes = [
        'paper_width' => 80,
        'receipt_language' => 'en',
        'show_logo' => true,
        'show_vat' => true,
    ];

    protected function casts(): array
    {
        return [
            'paper_width' => 'integer',
            'show_logo' => 'boolean',
            'show_vat' => 'boolean',
            'payment_methods' => 'array',
        ];
    }

    /**
     * Every method with its stored choice. Only cash is on until someone
     * switches the others on.
     *
     * @return array<string, array{enabled: bool, number: string|null, account_type: string}>
     */
    public function paymentMethodOptions(): array
    {
        $options = [];

        foreach (PaymentMethod::cases() as $method) {
            $stored = $this->payment_methods[$method->value] ?? [];
            $options[$method->value] = [
                'enabled' => $stored['enabled'] ?? $method === PaymentMethod::Cash,
                'number' => $stored['number'] ?? null,
                'account_type' => $stored['account_type'] ?? 'merchant',
            ];
        }

        return $options;
    }

    public function accepts(PaymentMethod $method): bool
    {
        return $this->paymentMethodOptions()[$method->value]['enabled'];
    }
}
