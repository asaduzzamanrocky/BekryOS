<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\CashMovement;
use App\Models\CashShift;
use App\Models\Payment;
use App\Models\PaymentMethod as ConfiguredPaymentMethod;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Support\Display;
use App\Support\Money;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\App;

/**
 * What is printed, as plain data: already translated and formatted. One component in the
 * browser draws it, so the preview, the print and the reprint are always the same.
 *
 * @phpstan-type Document array{title: string, lang: string, logo: string|null, heading: string, lines: list<string>, subtitle: string|null, sections: list<array<string, mixed>>, footer: string|null}
 */
class PrintDocuments
{
    public function __construct(private readonly ShiftTotals $totals) {}

    /** @return array{document: Document, paper: array<string, mixed>} */
    public function sale(Sale $sale): array
    {
        $sale->loadMissing(['branch.settings', 'tenant.settings', 'payments', 'items', 'deliveryOrder']);

        return [
            'document' => $this->receipt($sale, $sale->branch->settings->receipt_language),
            'paper' => $sale->branch->settings->paper(),
        ];
    }

    /**
     * A made-up sale for the preview in settings, in every receipt language.
     *
     * @return array<string, Document>
     */
    public function samples(Branch $branch): array
    {
        $tenant = $branch->tenant;
        $sale = new Sale([
            'invoice_no' => "{$branch->code}-DV01-000123",
            'subtotal' => '420.00',
            'discount' => '20.00',
            'vat_rate' => '5.00',
            'vat_amount' => '19.05',
            'prices_include_vat' => true,
            'total' => '400.00',
            'currency_code' => $tenant->currency_code,
            'sold_at' => now(),
        ]);
        $sale->setRelations([
            'branch' => $branch,
            'tenant' => $tenant,
            'items' => new Collection([
                new SaleItem(['product_name' => 'Milk Bread', 'sku' => 'BRD-001', 'quantity' => 2, 'unit_price' => '80.00', 'line_total' => '160.00']),
                new SaleItem(['product_name' => 'চকলেট কেক স্লাইস', 'sku' => 'CKE-004', 'quantity' => 1, 'unit_price' => '260.00', 'line_total' => '260.00']),
            ]),
            'payments' => new Collection([
                new Payment(['method' => 'cash', 'amount' => '400.00', 'tendered_amount' => '500.00', 'change_amount' => '100.00']),
            ]),
        ]);

        return [
            'en' => $this->receipt($sale, 'en'),
            'bn' => $this->receipt($sale, 'bn'),
            'both' => $this->receipt($sale, 'both'),
        ];
    }

    /** @return array{document: Document, paper: array<string, mixed>} */
    public function shift(CashShift $shift): array
    {
        $shift->loadMissing(['branch.settings', 'branch.tenant.settings', 'register', 'opener', 'closer', 'approver']);
        $tenant = $shift->branch->tenant;
        $timezone = $shift->branch->timezone;
        // Staff read this one, so it is in the language of whoever prints it.
        $display = Display::current();
        $summary = $this->totals->summary($shift);
        $sums = $summary['movements'];
        $money = fn (int $paisa): string => $display->money(Money::fromPaisa($paisa), $tenant->currency_code);
        $difference = Money::toPaisa((string) $shift->difference);

        $times = [
            ['label' => __('Cashier'), 'value' => $shift->opener->name],
            ['label' => __('Opened'), 'value' => $display->dateTime($shift->opened_at, $timezone)],
        ];

        if ($shift->closed_at !== null) {
            $times[] = ['label' => __('Closed'), 'value' => $display->dateTime($shift->closed_at, $timezone)];

            if ($shift->closed_by !== $shift->opened_by) {
                $times[] = ['label' => __('Closed by'), 'value' => (string) $shift->closer?->name];
            }
        }

        $drawer = [
            ['label' => __('Opening cash'), 'value' => $money($sums['opening'])],
            ['label' => __('Cash sales'), 'value' => $money($sums['sale'])],
            ['label' => __('Refunds'), 'value' => $money(-$sums['refund'])],
            ['label' => __('Cash in'), 'value' => $money($sums['cash_in'])],
            ['label' => __('Cash out'), 'value' => $money(-$sums['cash_out'])],
            ['label' => __('Expected cash'), 'value' => $money($summary['expected_paisa']), 'strong' => true],
        ];

        if (! $shift->isOpen()) {
            $drawer[] = ['label' => __('Counted cash'), 'value' => $money(Money::toPaisa((string) $shift->counted_cash))];
            $drawer[] = ['label' => __('Difference'), 'value' => ($difference > 0 ? '+' : '').$money($difference)];
        }

        $movements = $shift->movements()
            ->whereIn('type', ['cash_in', 'cash_out', 'refund'])
            ->with('approver')
            ->orderBy('id')
            ->get()
            ->map(fn (CashMovement $movement): array => [
                'label' => __($movement->type->text()).': '.$movement->reason
                    .($movement->approver === null ? '' : ' ('.__('approved by :name', ['name' => $movement->approver->name]).')'),
                'value' => $money(($movement->type->takesCashOut() ? -1 : 1) * Money::toPaisa($movement->amount)),
            ])
            ->all();

        $notes = array_filter([
            $shift->notes === null ? null : __('Note').': '.$shift->notes,
            $shift->approver === null ? null : __('Difference approved by :name', ['name' => $shift->approver->name]),
        ]);

        return [
            'document' => [
                'title' => (string) __('Z-report'),
                'lang' => App::getLocale(),
                'logo' => null,
                'heading' => $tenant->name,
                'lines' => [
                    "{$shift->branch->name} · {$shift->register->name}",
                    (string) __('Shift no. :number', ['number' => $display->digits($shift->id)]),
                ],
                'subtitle' => (string) ($shift->isOpen() ? __('Shift so far (not closed)') : __('Z-report')),
                'sections' => array_values(array_filter([
                    ['type' => 'rows', 'title' => null, 'rows' => $times],
                    ['type' => 'rows', 'title' => __('Sales'), 'rows' => [
                        ['label' => __('Number of sales'), 'value' => $display->digits($summary['sales_count'])],
                        ...array_map(fn (array $method): array => [
                            'label' => $method['label'], 'value' => $money($method['paisa']),
                        ], $summary['methods']),
                        ['label' => __('Total sales'), 'value' => $money($summary['sales_paisa']), 'strong' => true],
                    ]],
                    ['type' => 'rows', 'title' => __('Cash in the drawer'), 'rows' => $drawer],
                    $movements === [] ? null : ['type' => 'rows', 'title' => __('Cash movements'), 'rows' => $movements],
                    $notes === [] ? null : ['type' => 'text', 'text' => implode("\n", $notes)],
                    ['type' => 'text', 'text' => __('Cashier signature').": ________________\n\n".__('Manager signature').': ________________'],
                ])),
                'footer' => null,
            ],
            'paper' => $shift->branch->settings->paper(),
        ];
    }

    /** @return Document */
    private function receipt(Sale $sale, string $language): array
    {
        $settings = $sale->branch->settings;
        $business = $sale->tenant->settings;
        $payment = $sale->payments->first();
        $deliveryOrder = $sale->deliveryOrder;
        $label = $this->labels($language);
        $locale = $language === 'both' ? 'bn' : $language;
        $display = new Display($language === 'both' ? 'en' : $language, $language === 'bn');
        $money = fn (string $amount): string => $display->money($amount, $sale->currency_code);
        $vatPaisa = Money::toPaisa($sale->vat_amount);
        $vatRate = ['rate' => $display->digits((float) $sale->vat_rate)];

        $totals = [['label' => $label('Subtotal'), 'value' => $money($sale->subtotal)]];

        if (Money::toPaisa($sale->discount) > 0) {
            $totals[] = ['label' => $label('Discount'), 'value' => '− '.$money($sale->discount)];
        }

        if ($deliveryOrder !== null && Money::toPaisa($deliveryOrder->delivery_charge) > 0) {
            $totals[] = [
                'label' => $label('Delivery charge'),
                'value' => $money($deliveryOrder->delivery_charge),
            ];
        }

        // Added VAT changes the sum, so it is never hidden.
        if ($vatPaisa > 0 && ! $sale->prices_include_vat) {
            $totals[] = ['label' => $label('VAT (:rate%)', $vatRate), 'value' => $money($sale->vat_amount)];
        }

        $paymentFeePaisa = $sale->payments->sum(fn (Payment $row): int => Money::toPaisa((string) $row->fee_amount));
        if ($paymentFeePaisa > 0) {
            $totals[] = ['label' => $label('Payment fee'), 'value' => $money(Money::fromPaisa($paymentFeePaisa))];
        }
        $totalDue = Money::fromPaisa(Money::toPaisa($sale->total) + $paymentFeePaisa);
        $totals[] = ['label' => $label('Total'), 'value' => $money($totalDue), 'strong' => true];

        if ($vatPaisa > 0 && $sale->prices_include_vat) {
            $totals[] = ['label' => $label('Includes VAT (:rate%)', $vatRate), 'value' => $money($sale->vat_amount), 'muted' => true, 'key' => 'vat'];
        }

        if ($payment !== null) {
            $method = ConfiguredPaymentMethod::query()
                ->where('tenant_id', $sale->tenant->id)
                ->where('code', $payment->method)
                ->first();
            $methodLabel = $method
                ? ($locale === 'bn' ? $method->name_bn : $method->name_en)
                : ucwords(str_replace('_', ' ', $payment->method));
            $totals[] = ['label' => $label($methodLabel), 'value' => $money($payment->tendered_amount)];

            if ($payment->reference !== null) {
                $totals[] = ['label' => $label('TrxID'), 'value' => $payment->reference];
            }

            if ($payment->method === 'cash') {
                $totals[] = ['label' => $label('Change'), 'value' => $money($payment->change_amount)];
            }
        } elseif ($deliveryOrder?->payment_mode === 'cod') {
            $totals[] = [
                'label' => $label('Collect on delivery'),
                'value' => $money($deliveryOrder->cod_amount),
            ];
        }

        return [
            'title' => $label('Receipt'),
            'lang' => $locale,
            'logo' => $business->logoUrl(),
            'heading' => $sale->tenant->name,
            'lines' => array_values(array_filter([
                $sale->branch->name,
                $settings->address ?? $business->address,
                $settings->phone ?? $business->phone,
                $business->bin_number === null ? null : (string) __('BIN: :number', ['number' => $business->bin_number], $locale),
                $settings->receipt_header,
            ])),
            'subtitle' => null,
            'sections' => [
                ['type' => 'rows', 'title' => null, 'start' => true, 'rows' => [
                    ['label' => $label('Invoice'), 'value' => $sale->invoice_no],
                    ['label' => $label('Date'), 'value' => $display->dateTime($sale->sold_at, $sale->branch->timezone)],
                ]],
                [
                    'type' => 'items',
                    'head' => ['item' => $label('Item'), 'price' => $label('Price'), 'quantity' => $label('Qty'), 'total' => $label('Total')],
                    'items' => $sale->items->sortBy('id')->map(fn (SaleItem $item): array => [
                        'name' => $item->product_name,
                        'price' => $money($item->unit_price),
                        'quantity' => $display->digits($item->quantity),
                        'total' => $money($item->line_total),
                    ])->values()->all(),
                ],
                ['type' => 'rows', 'title' => null, 'totals' => true, 'rows' => $totals],
            ],
            'footer' => $settings->receipt_footer ?? $label('Thank you for choosing us!'),
        ];
    }

    /**
     * The receipt is for the customer, so the branch decides its language, not the cashier.
     *
     * @return Closure(string, array<string, string>=): string
     */
    private function labels(string $language): Closure
    {
        return function (string $text, array $values = []) use ($language): string {
            $translated = (string) __($text, $values, $language === 'both' ? 'bn' : $language);
            $english = (string) __($text, $values, 'en');

            return $language === 'both' && $translated !== $english ? "{$translated} / {$english}" : $translated;
        };
    }
}
