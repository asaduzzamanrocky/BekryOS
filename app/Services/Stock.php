<?php

namespace App\Services;

use App\Models\ProductionBatch;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Stock
{
    public function add(
        int $tenantId,
        int $branchId,
        Product $product,
        User $creator,
        float $quantity,
        ?string $manufacturedAt = null,
        ?string $expiresAt = null,
        ?float $costPerUnit = null,
        ?string $note = null,
    ): ProductionBatch {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => __('Quantity must be greater than zero.')]);
        }

        $manufactured = $manufacturedAt ? now()->parse($manufacturedAt) : now();
        $expires = $expiresAt
            ? now()->parse($expiresAt)
            : $manufactured->copy()->addHours((int) ($product->shelf_life_hours ?? 48));

        $sequence = ProductionBatch::where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->whereDate('created_at', $manufactured->toDateString())
            ->count() + 1;
        $branchCode = $product->branchPrices()->where('branch_id', $branchId)->first()?->branch?->code
            ?? 'BR';
        $batchNo = sprintf('%s-%s-%03d', $branchCode, $manufactured->format('Ymd'), $sequence);

        $batch = ProductionBatch::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'product_id' => $product->id,
            'batch_no' => $batchNo,
            'quantity' => number_format($quantity, 3, '.', ''),
            'quantity_remaining' => number_format($quantity, 3, '.', ''),
            'manufactured_at' => $manufactured,
            'expires_at' => $expires,
            'cost_per_unit' => $costPerUnit === null ? null : number_format($costPerUnit, 2, '.', ''),
            'created_by' => $creator->id,
            'note' => $note,
        ]);

        StockMovement::create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'batch_id' => $batch->id,
            'product_id' => $product->id,
            'created_by' => $creator->id,
            'source_type' => 'production',
            'source_id' => $batch->id,
            'type' => 'production_in',
            'quantity' => number_format($quantity, 3, '.', ''),
            'reason' => $note,
            'created_at' => now(),
        ]);

        return $batch;
    }

    public function deduct(
        int $tenantId,
        int $branchId,
        User $creator,
        Product $product,
        float $quantity,
        ?Sale $sale = null,
        bool $allowExpiredOverride = false,
    ): void {
        if (! $product->track_stock) {
            return;
        }

        $remaining = $quantity;
        $batches = ProductionBatch::query()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('product_id', $product->id)
            ->where('quantity_remaining', '>', 0)
            ->where(fn ($query) => $allowExpiredOverride
                ? $query
                : $query->where('expires_at', '>', now()))
            ->orderBy('expires_at')
            ->lockForUpdate()
            ->get();

        $available = (float) $batches->sum(fn (ProductionBatch $batch): float => (float) $batch->quantity_remaining);
        if ($available + 0.0001 < $quantity) {
            throw ValidationException::withMessages([
                'items' => __(':product is out of stock or below the requested quantity.', ['product' => $product->name]),
            ]);
        }

        if (! $allowExpiredOverride) {
            $expired = ProductionBatch::query()
                ->where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->where('quantity_remaining', '>', 0)
                ->where('expires_at', '<=', now())
                ->exists();
            if ($expired) {
                // Available valid batches are used first; never mix in expired stock silently.
            }
        }

        foreach ($batches as $batch) {
            if ($remaining <= 0.0001) {
                break;
            }
            $take = min($remaining, (float) $batch->quantity_remaining);
            $batch->quantity_remaining = number_format((float) $batch->quantity_remaining - $take, 3, '.', '');
            $batch->save();

            StockMovement::create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'batch_id' => $batch->id,
                'product_id' => $product->id,
                'created_by' => $creator->id,
                'source_type' => $sale ? 'sale' : null,
                'source_id' => $sale?->id,
                'type' => 'sale_out',
                'quantity' => number_format($take, 3, '.', ''),
                'created_at' => now(),
            ]);
            $remaining -= $take;
        }
    }

    public function undoProduction(ProductionBatch $batch, User $creator): void
    {
        if ($batch->created_at->diffInMinutes(now()) > 5) {
            throw ValidationException::withMessages(['batch' => __('The 5-minute undo window has expired.')]);
        }
        if (StockMovement::where('source_type', 'undo')->where('source_id', $batch->id)->exists()) {
            throw ValidationException::withMessages(['batch' => __('This production entry was already undone.')]);
        }

        $batch->quantity_remaining = '0.000';
        $batch->save();
        StockMovement::create([
            'tenant_id' => $batch->tenant_id,
            'branch_id' => $batch->branch_id,
            'batch_id' => $batch->id,
            'product_id' => $batch->product_id,
            'created_by' => $creator->id,
            'source_type' => 'undo',
            'source_id' => $batch->id,
            'type' => 'adjustment',
            'quantity' => '-'.number_format((float) $batch->quantity, 3, '.', ''),
            'reason' => 'Production entry undone',
            'created_at' => now(),
        ]);
    }
}
