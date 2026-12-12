<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $price
 */
class ProductBranchPrice extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'branch_id',
        'product_id',
        'price',
        'currency_code',
        'low_stock_alert',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'low_stock_alert' => 'decimal:3',
        ];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
