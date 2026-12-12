<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethod;
use App\Enums\SmsTemplate;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\TenantContext;
use App\Support\Money;
use App\Support\Vat;
use Illuminate\Http\JsonResponse;

class PosCatalogController extends Controller
{
    public function __invoke(TenantContext $context): JsonResponse
    {
        $tenant = $context->tenantOrFail();
        $branch = $context->branchOrFail();
        $tax = $tenant->settings;
        $methods = $branch->settings->paymentMethodOptions();
        $products = Product::query()
            ->where('is_active', true)
            ->whereHas('branchPrices', fn ($query) => $query
                ->where('branch_id', $branch->getKey())
                ->where('currency_code', $tenant->currency_code))
            ->with('category')
            ->with(['branchPrices' => fn ($query) => $query
                ->where('branch_id', $branch->getKey())
                ->where('currency_code', $tenant->currency_code)])
            ->orderBy('name')
            ->get();

        return response()->json([
            'tenant' => [
                'name' => $tenant->name,
                'currency_code' => $tenant->currency_code,
            ],
            'tax' => [
                'basis_points' => Vat::basisPoints($tax->vat_rate),
                'included' => $tax->prices_include_vat,
            ],
            'payment_methods' => collect(PaymentMethod::cases())
                ->filter(fn (PaymentMethod $method): bool => $methods[$method->value]['enabled'])
                ->map(fn (PaymentMethod $method): array => [
                    'value' => $method->value,
                    'label' => $method->label(),
                    'is_wallet' => $method->isMobileWallet(),
                    'number' => $methods[$method->value]['number'],
                    'account_type' => $methods[$method->value]['account_type'],
                ])
                ->values(),
            // Whether to ask for the customer's phone.
            'sms_receipts' => $tenant->smsSettings->sends(SmsTemplate::SaleReceipt),
            'branch' => [
                'id' => $branch->getKey(),
                'name' => $branch->name,
                'code' => $branch->code,
            ],
            'categories' => $products
                ->map(fn (Product $product): array => [
                    'id' => $product->category->getKey(),
                    'name' => $product->category->name,
                ])
                ->unique('id')
                ->values(),
            'products' => $products->map(fn (Product $product): array => [
                'id' => $product->getKey(),
                'name' => $product->name,
                'sku' => $product->sku,
                'image_url' => $product->image_url,
                'category_id' => $product->category->getKey(),
                'category' => $product->category->name,
                'price_paisa' => Money::toPaisa($product->branchPrices->firstOrFail()->price),
            ])->values(),
        ]);
    }
}
