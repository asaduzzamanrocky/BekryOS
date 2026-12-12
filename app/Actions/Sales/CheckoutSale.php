<?php

namespace App\Actions\Sales;

use App\Models\Branch;
use App\Models\DeviceSequence;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\TenantContext;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutSale
{
    private const DEVICE_CODE = 'DV01';

    private const MAX_AMOUNT_PAISA = 999_999_999_999;

    private const MAX_LINE_QUANTITY = 999;

    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     * @return array<string, mixed>
     */
    public function handle(
        array $items,
        int $discountPaisa,
        int $cashTenderedPaisa,
        TenantContext $context,
    ): array {
        $items = $this->mergeDuplicateLines($items);

        return DB::transaction(function () use (
            $items,
            $discountPaisa,
            $cashTenderedPaisa,
            $context,
        ): array {
            $tenant = $context->tenantOrFail();
            $currentBranch = $context->branchOrFail();

            $branch = Branch::query()
                ->whereKey($currentBranch->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $productIds = array_column($items, 'product_id');
            $products = Product::query()
                ->whereKey($productIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'items' => 'One or more selected products are unavailable.',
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
                    'items' => 'One or more products do not have a price for this branch.',
                ]);
            }

            $lineItems = [];
            $subtotalPaisa = 0;

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $price = $prices->get($item['product_id']);

                if ($product === null || $price === null) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more selected products are unavailable.',
                    ]);
                }

                $unitPricePaisa = Money::toPaisa($price->price);
                $lineTotalPaisa = $unitPricePaisa * $item['quantity'];
                $subtotalPaisa += $lineTotalPaisa;

                if ($subtotalPaisa > self::MAX_AMOUNT_PAISA) {
                    throw ValidationException::withMessages([
                        'items' => 'The sale total exceeds the supported amount.',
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
                    'discount_paisa' => 'The discount cannot exceed the subtotal.',
                ]);
            }

            $totalPaisa = $subtotalPaisa - $discountPaisa;

            if ($cashTenderedPaisa < $totalPaisa) {
                throw ValidationException::withMessages([
                    'cash_tendered_paisa' => 'Cash tendered must cover the amount due.',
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
                'uuid' => (string) Str::uuid(),
                'invoice_no' => $invoiceNo,
                'subtotal' => Money::fromPaisa($subtotalPaisa),
                'discount' => Money::fromPaisa($discountPaisa),
                'total' => Money::fromPaisa($totalPaisa),
                'currency_code' => $tenant->currency_code,
                'status' => 'completed',
                'sold_at' => now()->utc(),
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
                'method' => 'cash',
                'amount' => Money::fromPaisa($totalPaisa),
                'tendered_amount' => Money::fromPaisa($cashTenderedPaisa),
                'change_amount' => Money::fromPaisa($changePaisa),
                'currency_code' => $tenant->currency_code,
            ]);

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
                'total_paisa' => $totalPaisa,
                'cash_tendered_paisa' => $cashTenderedPaisa,
                'change_paisa' => $changePaisa,
            ];
        }, attempts: 5);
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
                    'items' => 'A product quantity cannot exceed '.self::MAX_LINE_QUANTITY.' per sale.',
                ]);
            }

            $merged[$productId] = ['product_id' => $productId, 'quantity' => $quantity];
        }

        return array_values($merged);
    }
}
