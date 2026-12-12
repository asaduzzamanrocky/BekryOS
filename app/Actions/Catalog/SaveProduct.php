<?php

namespace App\Actions\Catalog;

use App\Enums\AuditAction;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Services\Audit;
use App\Services\TenantContext;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class SaveProduct
{
    public function __construct(private readonly Audit $audit) {}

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

                $old = ProductBranchPrice::query()->where($key)->value('price');
                $new = $price === null ? null : Money::fromPaisa(Money::toPaisa($price));

                if ($old !== $new) {
                    $this->audit->record(AuditAction::PriceChanged, $product->name, ['price' => [$old, $new]], $branchId);
                }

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
