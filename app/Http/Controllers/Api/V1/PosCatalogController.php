<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\TenantContext;
use App\Support\Money;
use Illuminate\Http\JsonResponse;

class PosCatalogController extends Controller
{
    public function __invoke(TenantContext $context): JsonResponse
    {
        $tenant = $context->tenantOrFail();
        $branch = $context->branchOrFail();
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
