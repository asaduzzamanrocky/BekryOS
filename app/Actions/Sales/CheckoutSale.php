<?php

namespace App\Actions\Sales;

use App\Enums\CashMovementType;
use App\Models\Branch;
use App\Models\CashShift;
use App\Models\DeliveryOrder;
use App\Models\DeliveryZone;
use App\Models\DeviceSequence;
use App\Models\Payment;
use App\Models\PaymentMethod as ConfiguredPaymentMethod;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\Accounting;
use App\Services\AccountResolver;
use App\Services\SmsSender;
use App\Services\Stock;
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

    public function __construct(
        private readonly SmsSender $sms,
        private readonly Accounting $accounting,
        private readonly Stock $stock,
        private readonly AccountResolver $accounts,
    ) {}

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
        string $method = 'cash',
        ?string $reference = null,
        ?string $senderNumber = null,
        ?string $customerName = null,
        ?string $customerPhone = null,
        array $delivery = [],
        bool $sendSms = false,
        ?string $smsPhone = null,
        array $splitPayments = [],
    ): array {
        $items = $this->mergeDuplicateLines($items);
        $methodCode = $method;

        $sale = null;
        $receipt = DB::transaction(function () use (
            $seller,
            $items,
            $discountPaisa,
            $cashTenderedPaisa,
            $context,
            $methodCode,
            $reference,
            $senderNumber,
            $customerName,
            $customerPhone,
            $delivery,
            $splitPayments,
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

            $orderType = $delivery['order_type'] ?? 'walk_in';
            $paymentMode = $delivery['payment_mode'] ?? 'paid';
            $isCod = $orderType === 'delivery' && $paymentMode === 'cod';
            if ($paymentMode === 'cod' && ! $isCod) {
                throw ValidationException::withMessages([
                    'payment_mode' => __('Cash on delivery is available only for delivery orders.'),
                ]);
            }
            if ($isCod && $splitPayments !== []) {
                throw ValidationException::withMessages([
                    'payments' => __('Cash on delivery cannot be combined with payments collected at checkout.'),
                ]);
            }

            $deliveryZone = null;
            $deliveryChargePaisa = 0;
            if ($orderType === 'delivery') {
                if (empty($delivery['zone_id'])) {
                    throw ValidationException::withMessages([
                        'delivery_zone_id' => __('Choose a delivery zone.'),
                    ]);
                }
                $deliveryZone = DeliveryZone::query()
                    ->where('tenant_id', $tenant->id)
                    ->where('branch_id', $branch->id)
                    ->find((int) $delivery['zone_id']);
                if ($deliveryZone === null) {
                    throw ValidationException::withMessages([
                        'delivery_zone_id' => __('Choose a delivery zone for this branch.'),
                    ]);
                }
                $deliveryChargePaisa = Money::toPaisa((string) $deliveryZone->charge);
            }

            $activeMethods = [];
            if (! $isCod && $splitPayments === []) {
                $configuredMethod = $this->activeMethod($tenant->id, $branch->id, $methodCode, 'payment_method');
                if ($configuredMethod->requires_trx_id && (blank($reference) || blank($senderNumber))) {
                    throw ValidationException::withMessages([
                        'payment_reference' => __('Enter the TrxID from the customer’s payment.'),
                        'sender_number' => __('Enter the sender’s mobile number.'),
                    ]);
                }
                $activeMethods[$methodCode] = $configuredMethod;
            } elseif (! $isCod) {
                foreach ($splitPayments as $index => $payment) {
                    $code = (string) ($payment['method'] ?? '');
                    $configuredMethod = $this->activeMethod($tenant->id, $branch->id, $code, "payments.{$index}.method");
                    if ($configuredMethod->requires_trx_id && (blank($payment['reference'] ?? null) || blank($payment['sender_number'] ?? null))) {
                        throw ValidationException::withMessages([
                            "payments.{$index}.reference" => __('Enter the TrxID from the customer’s payment.'),
                            "payments.{$index}.sender_number" => __('Enter the sender’s mobile number.'),
                        ]);
                    }
                    $activeMethods[$code] = $configuredMethod;
                }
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
            ['vat' => $vatPaisa, 'total' => $goodsTotalPaisa] = Vat::apply(
                $subtotalPaisa - $discountPaisa,
                Vat::basisPoints($taxSettings->vat_rate),
                $taxSettings->prices_include_vat,
            );
            $totalPaisa = $goodsTotalPaisa + $deliveryChargePaisa;
            if ($totalPaisa > self::MAX_AMOUNT_PAISA) {
                throw ValidationException::withMessages([
                    'items' => __('The sale total exceeds the supported amount.'),
                ]);
            }
            if ($splitPayments !== []) {
                $splitTotal = array_sum(array_map(fn (array $payment): int => (int) $payment['amount_paisa'], $splitPayments));
                if ($splitTotal !== $totalPaisa) {
                    throw ValidationException::withMessages([
                        'payments' => __('Split payment amounts must equal the sale total.'),
                    ]);
                }
            }

            $allocations = [];
            $totalFeePaisa = 0;
            $paymentRows = $isCod
                ? []
                : ($splitPayments === []
                    ? [['method' => $methodCode, 'amount_paisa' => $totalPaisa, 'reference' => $reference, 'sender_number' => $senderNumber]]
                    : $splitPayments);
            foreach ($paymentRows as $payment) {
                $code = (string) $payment['method'];
                $baseAmount = (int) $payment['amount_paisa'];
                $configuredMethod = $activeMethods[$code];
                $feePaisa = $configuredMethod->customer_pays_fee
                    ? (int) round($baseAmount * (float) $configuredMethod->fee_percent / 100)
                    : 0;
                $totalFeePaisa += $feePaisa;
                $allocations[] = [
                    ...$payment,
                    'method' => $code,
                    'amount_paisa' => $baseAmount,
                    'fee_paisa' => $feePaisa,
                    'charged_paisa' => $baseAmount + $feePaisa,
                ];
            }
            $amountDuePaisa = $totalPaisa + $totalFeePaisa;
            $cashAmountPaisa = collect($allocations)->sum(fn (array $payment): int => $activeMethods[$payment['method']]->type === 'cash' ? $payment['charged_paisa'] : 0);
            $isCash = $cashAmountPaisa > 0;

            if ($isCod) {
                $cashTenderedPaisa = 0;
            } elseif ($splitPayments !== []) {
                $cashTenderedPaisa = $cashAmountPaisa;
            } elseif (! $isCash) {
                $cashTenderedPaisa = $amountDuePaisa;
            }

            $cashDuePaisa = $cashAmountPaisa;
            if ($cashTenderedPaisa < $cashDuePaisa) {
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

            if (in_array($orderType, ['pickup', 'delivery'], true)) {
                DeliveryOrder::create([
                    'tenant_id' => $tenant->id,
                    'branch_id' => $branch->id,
                    'sale_id' => $sale->id,
                    'zone_id' => $deliveryZone?->id,
                    'order_type' => $orderType,
                    'customer_name' => $customerName ?: 'Walk-in customer',
                    'customer_phone' => $customerPhone ?: '',
                    'address' => $delivery['address'] ?? null,
                    'delivery_charge' => Money::fromPaisa($deliveryChargePaisa),
                    'scheduled_at' => $delivery['scheduled_at'] ?? null,
                    'time_slot' => $delivery['time_slot'] ?? null,
                    'note' => $delivery['note'] ?? null,
                    'payment_mode' => $paymentMode,
                    'cod_amount' => $isCod
                        ? Money::fromPaisa($totalPaisa)
                        : '0.00',
                    'status' => 'pending',
                ]);
            }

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
                $this->stock->deduct(
                    $tenant->id,
                    $branch->id,
                    $seller,
                    $product,
                    (float) $lineItem['quantity'],
                    $sale,
                    false,
                );
            }

            $changePaisa = $splitPayments === [] && $isCash ? $cashTenderedPaisa - $amountDuePaisa : 0;
            foreach ($allocations as $payment) {
                Payment::create([
                    'branch_id' => $branch->getKey(),
                    'sale_id' => $sale->getKey(),
                    'method' => $payment['method'],
                    'reference' => $payment['reference'] ?? null,
                    'sender_number' => $payment['sender_number'] ?? null,
                    'amount' => Money::fromPaisa($payment['charged_paisa']),
                    'fee_amount' => Money::fromPaisa($payment['fee_paisa']),
                    'tendered_amount' => Money::fromPaisa($splitPayments === [] ? $cashTenderedPaisa : $payment['charged_paisa']),
                    'change_amount' => Money::fromPaisa($splitPayments === [] && $isCash ? $changePaisa : 0),
                    'currency_code' => $tenant->currency_code,
                ]);
            }

            $salesAccount = $this->accounts->sales($tenant->id, $branch->id);
            $saleLines = [];
            if ($isCod) {
                $saleLines[] = [
                    'account_id' => $this->accounts->codReceivable($tenant->id, $branch->id)->id,
                    'debit' => Money::fromPaisa($totalPaisa),
                ];
            } else {
                foreach ($allocations as $payment) {
                    $assetAccount = $this->accounts->payment($tenant->id, $branch->id, $payment['method']);
                    $saleLines[] = ['account_id' => $assetAccount->id, 'debit' => Money::fromPaisa($payment['charged_paisa'])];
                }
            }
            $vatAmount = Money::fromPaisa($vatPaisa);
            $salesAmount = Money::fromPaisa($goodsTotalPaisa - $vatPaisa);
            $saleLines[] = ['account_id' => $salesAccount->id, 'credit' => $salesAmount];
            if ($vatPaisa > 0) {
                $saleLines[] = ['account_id' => $this->accounts->vat($tenant->id, $branch->id)->id, 'credit' => $vatAmount];
            }
            if ($deliveryChargePaisa > 0) {
                $saleLines[] = [
                    'account_id' => $this->accounts->delivery($tenant->id, $branch->id)->id,
                    'credit' => Money::fromPaisa($deliveryChargePaisa),
                ];
            }
            if ($totalFeePaisa > 0) {
                $saleLines[] = [
                    'account_id' => $this->accounts->otherIncome($tenant->id, $branch->id)->id,
                    'credit' => Money::fromPaisa($totalFeePaisa),
                ];
            }
            $this->accounting->post(
                $tenant->id,
                $branch->id,
                $seller->id,
                'sale',
                $sale->id,
                'POS sale '.$sale->invoice_no,
                $saleLines,
            );

            if ($isCash) {
                $shift->movements()->create([
                    'branch_id' => $branch->getKey(),
                    'sale_id' => $sale->getKey(),
                    'type' => CashMovementType::Sale,
                    'amount' => Money::fromPaisa($cashAmountPaisa),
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
                'delivery_charge_paisa' => $deliveryChargePaisa,
                'payment_fee_paisa' => $totalFeePaisa,
                'amount_due_paisa' => $amountDuePaisa,
                'payment_method' => $isCod ? 'cod' : $methodCode,
                'cash_tendered_paisa' => $cashTenderedPaisa,
                'change_paisa' => $changePaisa,
            ];
        }, attempts: 5);

        // The sale is already done, so a problem with the SMS must not look like a failed sale.
        if ($sale instanceof Sale && $sendSms) {
            rescue(fn () => $this->sms->saleReceipt($sale, $smsPhone));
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

    private function activeMethod(int $tenantId, int $branchId, string $code, string $errorKey): ConfiguredPaymentMethod
    {
        $method = ConfiguredPaymentMethod::query()
            ->where('tenant_id', $tenantId)
            ->where('code', $code)
            ->where('is_active', true)
            ->whereHas('branches', fn ($query) => $query
                ->where('branches.id', $branchId)
                ->where('branch_payment_methods.is_active', true))
            ->first();
        if (! $method) {
            throw ValidationException::withMessages([
                $errorKey => __('This payment method is switched off for this branch.'),
            ]);
        }

        return $method;
    }
}
