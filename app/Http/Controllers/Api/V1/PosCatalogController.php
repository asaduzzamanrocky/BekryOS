<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SmsTemplate;
use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Services\TenantContext;
use App\Support\Money;
use App\Support\Vat;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PosCatalogController extends Controller
{
    public function __invoke(TenantContext $context): JsonResponse
    {
        $tenant = $context->tenantOrFail();
        $branch = $context->branchOrFail();
        $tax = $tenant->settings;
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
            'payment_methods' => PaymentMethod::query()
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->with(['branches' => fn ($query) => $query->where('branches.id', $branch->id)])
                ->orderBy('sort_order')
                ->get()
                ->filter(fn (PaymentMethod $method): bool => $method->branches->contains('id', $branch->id)
                    && (bool) $method->branches->first()?->pivot?->is_active)
                ->map(fn (PaymentMethod $method): array => [
                    'value' => $method->code,
                    'label' => app()->getLocale() === 'bn' ? $method->name_bn : $method->name_en,
                    'type' => $method->type,
                    'is_wallet' => $method->type === 'mobile_wallet',
                    'requires_trx_id' => $method->requires_trx_id,
                    'fee_percent' => (float) $method->fee_percent,
                    'customer_pays_fee' => $method->customer_pays_fee,
                    'qr_url' => $method->qr_path ? Storage::disk('public')->url($method->qr_path) : null,
                    'number' => $method->branches->first()?->pivot?->wallet_number_override
                        ?? $method->wallet_number,
                    'account_type' => $method->account_kind,
                ])
                ->values(),
            'delivery_zones' => DeliveryZone::query()
                ->where('tenant_id', $tenant->id)
                ->where('branch_id', $branch->id)
                ->orderBy('name')
                ->get()
                ->map(fn (DeliveryZone $zone): array => [
                    'id' => $zone->id,
                    'name' => $zone->name,
                    'charge_paisa' => Money::toPaisa($zone->charge),
                ])
                ->values(),
            'delivery_time_slots' => DB::table('delivery_time_slots')
                ->where('tenant_id', $tenant->id)
                ->where('branch_id', $branch->id)
                ->where('is_active', true)
                ->orderBy('starts_at')
                ->get(['id', 'name', 'starts_at', 'ends_at']),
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
