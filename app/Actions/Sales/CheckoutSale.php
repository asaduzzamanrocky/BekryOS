<?php

namespace App\Actions\Sales;

use App\Enums\CashMovementType;
use App\Enums\PaymentMethod;
use App\Models\Branch;
use App\Models\CashShift;
use App\Models\DeviceSequence;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\SmsSender;
use App\Services\TenantContext;
use App\Support\Money;
use App\Support\Vat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutSale
{
    private const DEVICE_CODE = 'DV01';

    private const MAX_AMOUNT_PAISA = 999_999_999_999;

    private const MAX_LINE_QUANTITY = 999;

    public function __construct(private readonly SmsSender $sms) {}

    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     * @return array<string, mixed>
     */
    public function handle(
        User $seller,
        array $items,
        int $discountPaisa,
        int $cashTenderedPaisa,
        TenantContext $context,
        PaymentMethod $method = PaymentMethod::Cash,
        ?string $reference = null,
        ?string $customerName = null,
        ?string $customerPhone = null,
    ): array {
        $items = $this->mergeDuplicateLines($items);

        $sale = null;
        $receipt = DB::transaction(function () use (
            $seller,
            $items,
            $discountPaisa,
            $cashTenderedPaisa,
            $context,
            $method,
            $reference,
            $customerName,
            $customerPhone,
            &$sale,
        ): array {
            $tenant = $context->tenantOrFail();
            $currentBranch = $context->branchOrFail();

            $branch = Branch::query()
                ->whereKey($currentBranch->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Locked until the sale is stored, so the shift cannot close halfway through it.
            $shift = CashShift::query()
                ->where('branch_id', $branch->getKey())
                ->where('open_user_id', $seller->getKey())
                ->lockForUpdate()
                ->first();

            if ($shift === null) {
                throw ValidationException::withMessages([
                    'shift' => __('Open the cash register before you continue.'),
                ]);
            }

            if (! $branch->settings->accepts($method)) {
                throw ValidationException::withMessages([
                    'payment_method' => __('This payment method is switched off for this branch.'),
                ]);
            }

            $productIds = array_column($items, 'product_id');
            $products = Product::query()
                ->whereKey($productIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'items' => __('One or more selected products are unavailable.'),
                ]);
            }

            $prices = ProductBranchPrice::query()
                ->where('branch_id', $branch->getKey())
                ->where('currency_code', $tenant->currency_code)
                ->whereIn('product_id', $productIds)
                ->get()
                ->keyBy('product_id');

            if ($prices->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'items' => __('One or more products do not have a price for this branch.'),
                ]);
            }

            $lineItems = [];
            $subtotalPaisa = 0;

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $price = $prices->get($item['product_id']);

                if ($product === null || $price === null) {
                    throw ValidationException::withMessages([
                        'items' => __('One or more selected products are unavailable.'),
                    ]);
                }

                $unitPricePaisa = Money::toPaisa($price->price);
                $lineTotalPaisa = $unitPricePaisa * $item['quantity'];
                $subtotalPaisa += $lineTotalPaisa;

                if ($subtotalPaisa > self::MAX_AMOUNT_PAISA) {
                    throw ValidationException::withMessages([
                        'items' => __('The sale total exceeds the supported amount.'),
                    ]);
                }

                $lineItems[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'unit_price_paisa' => $unitPricePaisa,
                    'line_total_paisa' => $lineTotalPaisa,
                ];
            }

            if ($discountPaisa > $subtotalPaisa) {
                throw ValidationException::withMessages([
                    'discount_paisa' => __('The discount cannot exceed the subtotal.'),
                ]);
            }

            $taxSettings = $tenant->settings;
            ['vat' => $vatPaisa, 'total' => $totalPaisa] = Vat::apply(
                $subtotalPaisa - $discountPaisa,
                Vat::basisPoints($taxSettings->vat_rate),
                $taxSettings->prices_include_vat,
            );

            // Only cash is handed over and can need change. The other methods are
            // charged for exactly the amount due.
            if ($method !== PaymentMethod::Cash) {
                $cashTenderedPaisa = $totalPaisa;
            }

            if ($cashTenderedPaisa < $totalPaisa) {
                throw ValidationException::withMessages([
                    'cash_tendered_paisa' => __('Cash tendered must cover the amount due.'),
                ]);
            }

            $sequence = DeviceSequence::query()->firstOrCreate(
                [
                    'branch_id' => $branch->getKey(),
                    'device_code' => self::DEVICE_CODE,
                ],
                ['last_number' => 0],
            );
            $sequence = DeviceSequence::query()
                ->whereKey($sequence->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $sequence->last_number++;
            $sequence->save();

            $invoiceNo = sprintf(
                '%s-%s-%s',
                $branch->code,
                self::DEVICE_CODE,
                str_pad((string) $sequence->last_number, 6, '0', STR_PAD_LEFT),
            );

            $sale = Sale::create([
                'branch_id' => $branch->getKey(),
                'shift_id' => $shift->getKey(),
                'uuid' => (string) Str::uuid(),
                'invoice_no' => $invoiceNo,
                'subtotal' => Money::fromPaisa($subtotalPaisa),
                'discount' => Money::fromPaisa($discountPaisa),
                'vat_rate' => $taxSettings->vat_rate,
                'vat_amount' => Money::fromPaisa($vatPaisa),
                'prices_include_vat' => $taxSettings->prices_include_vat,
                'total' => Money::fromPaisa($totalPaisa),
                'currency_code' => $tenant->currency_code,
                'status' => 'completed',
                'sold_at' => now()->utc(),
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
            ]);

            foreach ($lineItems as $lineItem) {
                $product = $lineItem['product'];
                SaleItem::create([
                    'branch_id' => $branch->getKey(),
                    'sale_id' => $sale->getKey(),
                    'product_id' => $product->getKey(),
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $lineItem['quantity'],
                    'unit_price' => Money::fromPaisa($lineItem['unit_price_paisa']),
                    'line_total' => Money::fromPaisa($lineItem['line_total_paisa']),
                ]);
            }

            $changePaisa = $cashTenderedPaisa - $totalPaisa;
            Payment::create([
                'branch_id' => $branch->getKey(),
                'sale_id' => $sale->getKey(),
                'method' => $method->value,
                'reference' => $reference,
                'amount' => Money::fromPaisa($totalPaisa),
                'tendered_amount' => Money::fromPaisa($cashTenderedPaisa),
                'change_amount' => Money::fromPaisa($changePaisa),
                'currency_code' => $tenant->currency_code,
            ]);

            if ($method === PaymentMethod::Cash) {
                $shift->movements()->create([
                    'branch_id' => $branch->getKey(),
                    'sale_id' => $sale->getKey(),
                    'type' => CashMovementType::Sale,
                    'amount' => Money::fromPaisa($totalPaisa),
                    'created_by' => $seller->getKey(),
                ]);
            }

            return [
                'uuid' => $sale->uuid,
                'invoice_no' => $sale->invoice_no,
                'bakery_name' => $tenant->name,
                'branch_name' => $branch->name,
                'currency_code' => $tenant->currency_code,
                'sold_at' => $sale->sold_at->toIso8601String(),
                'items' => array_map(
                    fn (array $lineItem): array => [
                        'name' => $lineItem['product']->name,
                        'sku' => $lineItem['product']->sku,
                        'quantity' => $lineItem['quantity'],
                        'unit_price_paisa' => $lineItem['unit_price_paisa'],
                        'line_total_paisa' => $lineItem['line_total_paisa'],
                    ],
                    $lineItems,
                ),
                'subtotal_paisa' => $subtotalPaisa,
                'discount_paisa' => $discountPaisa,
                'vat_paisa' => $vatPaisa,
                'total_paisa' => $totalPaisa,
                'payment_method' => $method->value,
                'cash_tendered_paisa' => $cashTenderedPaisa,
                'change_paisa' => $changePaisa,
            ];
        }, attempts: 5);

        // The sale is already done, so a problem with the SMS must not look like a failed sale.
        if ($sale instanceof Sale) {
            rescue(fn () => $this->sms->saleReceipt($sale));
        }

        return $receipt;
    }

    /**
     * Combine repeated products into one line so each product is priced and stored once.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     * @return array<int, array{product_id: int, quantity: int}>
     */
    private function mergeDuplicateLines(array $items): array
    {
        $merged = [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $quantity = ($merged[$productId]['quantity'] ?? 0) + (int) $item['quantity'];

            if ($quantity > self::MAX_LINE_QUANTITY) {
                throw ValidationException::withMessages([
                    'items' => __('A product quantity cannot exceed :max per sale.', ['max' => self::MAX_LINE_QUANTITY]),
                ]);
            }

            $merged[$productId] = ['product_id' => $productId, 'quantity' => $quantity];
        }

        return array_values($merged);
    }
}
