<?php

namespace App\Actions\Catalog;

use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;

class SaveProduct
{
    /**
     * @param  array{category_id: int, sku: string, name: string, image_url: string|null, is_active: bool, prices: array<int, string|null>}  $data
     */
    public function handle(?Product $product, array $data, TenantContext $context): Product
    {
        return DB::transaction(function () use ($product, $data, $context): Product {
            $product ??= new Product;
            $product->fill([
                'category_id' => $data['category_id'],
                'sku' => $data['sku'],
                'name' => $data['name'],
                'image_url' => $data['image_url'],
                'is_active' => $data['is_active'],
            ]);
            $product->save();

            foreach ($data['prices'] as $branchId => $price) {
                $key = ['branch_id' => $branchId, 'product_id' => $product->getKey()];

                if ($price === null) {
                    ProductBranchPrice::query()->where($key)->delete();

                    continue;
                }

                ProductBranchPrice::updateOrCreate($key, [
                    'price' => $price,
                    'currency_code' => $context->tenantOrFail()->currency_code,
                ]);
            }

            return $product;
        });
    }
}
