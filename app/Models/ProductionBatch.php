<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionBatch extends Model
{
    protected $fillable = [
        'tenant_id', 'branch_id', 'product_id', 'batch_no', 'quantity',
        'quantity_remaining', 'manufactured_at', 'expires_at', 'cost_per_unit',
        'created_by', 'note',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'quantity_remaining' => 'decimal:3',
            'manufactured_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'cost_per_unit' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'batch_id');
    }
}
