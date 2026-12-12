<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\AuditsChanges;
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
 * @property string $cash_out_limit
 * @property array<string, array{enabled?: bool, number?: string|null, account_type?: string|null}>|null $payment_methods
 */
class BranchSetting extends Model
{
    use AuditsChanges, BelongsToTenant;

    public const PAPER_WIDTHS = [80, 58];
    public const PAPER_PRESETS = ['58','76','80','104','A4','A5','Letter','Custom'];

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
        'cash_out_limit',
        'paper_preset','paper_width_mm','paper_height_mm','paper_margin_mm','font_size','logo_size','copies','auto_print','characters_per_line',
    ];

    protected $attributes = [
        'paper_width' => 80,
        'receipt_language' => 'en',
        'show_logo' => true,
        'show_vat' => true,
        'cash_out_limit' => '1000.00',
    ];

    protected function casts(): array
    {
        return [
            'paper_width' => 'integer',
            'show_logo' => 'boolean',
            'show_vat' => 'boolean',
            'payment_methods' => 'array',
            'cash_out_limit' => 'decimal:2',
            'paper_width_mm'=>'decimal:2','paper_height_mm'=>'decimal:2','paper_margin_mm'=>'decimal:2',
            'copies'=>'integer','auto_print'=>'boolean','characters_per_line'=>'integer',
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

    /**
     * The paper the browser draws and prints on.
     *
     * @return array<string, mixed>
     */
    public function paper(): array
    {
        $width = match ($this->paper_preset) {
            '58' => 58, '76' => 76, '80' => 80, '104' => 104,
            'A4' => 210, 'A5' => 148.5, 'Letter' => 215.9,
            'Custom' => (float) ($this->paper_width_mm ?? $this->paper_width),
            default => $this->paper_width,
        };
        return [
            'size' => (string) $this->paper_preset,
            'width' => $width,
            'height' => $this->paper_preset === 'Custom' ? (float) $this->paper_height_mm : null,
            'margin' => (float) $this->paper_margin_mm,
            'font_size' => $this->font_size,
            'font' => 'inter',
            'show_logo' => $this->show_logo,
            'logo_size' => $this->logo_size,
            'show_vat' => $this->show_vat,
            'bold_totals' => false,
            'copies' => $this->copies,
            'auto_print' => $this->auto_print,
            'characters_per_line' => $this->characters_per_line,
        ];
    }

    protected function auditSubject(): string
    {
        return 'Branch';
    }
}
