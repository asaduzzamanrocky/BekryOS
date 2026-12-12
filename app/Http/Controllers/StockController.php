<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\StockMovement;
use App\Services\Stock;
use App\Services\Accounting;
use App\Models\AccountingAccount;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class StockController extends Controller
{
    public function daily(Request $request, TenantContext $context, Stock $stock): Response
    {
        $branch = $context->branchOrFail();
        $query = Product::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->where('track_stock', true)
            ->when($request->string('search')->toString(), fn ($q, $search) => $q->where('name', 'like', '%'.$search.'%'))
            ->with(['branchPrices' => fn ($q) => $q->where('branch_id', $branch->id)]);
        $products = $query->get()->map(function (Product $product) use ($branch) {
            $stockQuantity = ProductionBatch::where('tenant_id', $product->tenant_id)
                ->where('branch_id', $branch->id)
                ->where('product_id', $product->id)
                ->sum('quantity_remaining');
            $today = StockMovement::where('tenant_id', $product->tenant_id)
                ->where('branch_id', $branch->id)
                ->where('product_id', $product->id)
                ->where('type', 'production_in')
                ->where('created_at', '>=', now()->startOfDay())
                ->sum('quantity');
            $nearest = ProductionBatch::where('tenant_id', $product->tenant_id)
                ->where('branch_id', $branch->id)
                ->where('product_id', $product->id)
                ->where('quantity_remaining', '>', 0)
                ->orderBy('expires_at')
                ->value('expires_at');

            return [
                'id' => $product->id,
                'name' => $product->name,
                'image_url' => $product->image_url,
                'stock' => (float) $stockQuantity,
                'today_produced' => (float) $today,
                'nearest_expiry' => $nearest,
                'unit' => $product->stock_unit,
                'shelf_life_hours' => $product->shelf_life_hours,
            ];
        });

        $todayBatches = ProductionBatch::where('tenant_id', $context->tenantOrFail()->id)
            ->where('branch_id', $branch->id)
            ->where('created_at', '>=', now()->startOfDay())
            ->with(['product', 'movements'])
            ->latest()
            ->get();

        return Inertia::render('stock/daily', [
            'products' => $products,
            'today' => $todayBatches,
        ]);
    }

    public function addDaily(Request $request, TenantContext $context, Stock $stock): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:999999'],
            'manufactured_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'cost_per_unit' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $product = Product::where('tenant_id', $context->tenantOrFail()->id)
            ->whereKey($data['product_id'])
            ->firstOrFail();
        $branch = $context->branchOrFail();

        $batch = $stock->add(
            $context->tenantOrFail()->id,
            $branch->id,
            $product,
            $request->user(),
            (float) $data['quantity'],
            $data['manufactured_at'] ?? null,
            $data['expires_at'] ?? null,
            isset($data['cost_per_unit']) ? (float) $data['cost_per_unit'] : null,
            $data['note'] ?? null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => ':quantity :unit added — expires :date',
        ]);
        return back()->with('success', "{$data['quantity']} {$product->stock_unit} added.");
    }

    public function undoProduction(TenantContext $context, Stock $stock, ProductionBatch $batch)
    {
        abort_unless($batch->tenant_id === $context->tenantOrFail()->id
            && $batch->branch_id === $context->branchOrFail()->id, 404);
        $stock->undoProduction($batch, request()->user());
        return back()->with('success', __('Production entry undone.'));
    }

    public function expiry(TenantContext $context): Response
    {
        $branch = $context->branchOrFail();
        $now = now();
        $batches = ProductionBatch::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->where('branch_id', $branch->id)
            ->where('quantity_remaining', '>', 0)
            ->with('product')
            ->orderBy('expires_at')
            ->get();

        return Inertia::render('stock/expiry', [
            'batches' => $batches,
            'now' => $now->toIso8601String(),
        ]);
    }

    public function batches(TenantContext $context): Response
    {
        $branch = $context->branchOrFail();
        $batches = ProductionBatch::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->where('branch_id', $branch->id)
            ->with('product')
            ->latest('manufactured_at')
            ->get();
        return Inertia::render('stock/batches', ['batches' => $batches]);
    }

    public function ledger(Request $request, TenantContext $context): Response
    {
        $branch = $context->branchOrFail();
        $query = StockMovement::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->where('branch_id', $branch->id)
            ->with(['batch.product']);
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('product')) {
            $query->where('product_id', $request->integer('product'));
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->string('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->string('to'));
        }
        $movements = $query->latest('created_at')->limit(500)->get();
        $products = Product::where('tenant_id', $context->tenantOrFail()->id)->orderBy('name')->get(['id', 'name']);
        return Inertia::render('stock/ledger', [
            'movements' => $movements,
            'products' => $products,
            'filters' => $request->only(['type', 'product', 'from', 'to']),
        ]);
    }

    public function wastageList(TenantContext $context): Response
    {
        $branch = $context->branchOrFail();
        $batches = ProductionBatch::where('tenant_id', $context->tenantOrFail()->id)
            ->where('branch_id', $branch->id)
            ->with('product')
            ->orderBy('expires_at')
            ->get();
        $movements = StockMovement::where('tenant_id', $context->tenantOrFail()->id)
            ->where('branch_id', $branch->id)
            ->where('type', 'wastage_out')
            ->with('batch.product')
            ->latest('created_at')
            ->get();
        return Inertia::render('stock/wastage', ['batches' => $batches, 'movements' => $movements]);
    }

    public function wastage(Request $request, TenantContext $context, Accounting $accounting): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'reason' => ['required', 'in:expired,damaged,other'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $batch = ProductionBatch::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->where('branch_id', $context->branchOrFail()->id)
            ->with('product')
            ->findOrFail($data['batch_id']);
        $quantity = (float) $data['quantity'];
        if ($quantity > (float) $batch->quantity_remaining) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'quantity' => __('The quantity cannot exceed the batch remaining quantity.'),
            ]);
        }

        $batch->quantity_remaining = number_format((float) $batch->quantity_remaining - $quantity, 3, '.', '');
        $batch->save();
        StockMovement::create([
            'tenant_id' => $batch->tenant_id,
            'branch_id' => $batch->branch_id,
            'batch_id' => $batch->id,
            'product_id' => $batch->product_id,
            'created_by' => $request->user()->id,
            'source_type' => 'wastage',
            'source_id' => $batch->id,
            'type' => 'wastage_out',
            'quantity' => number_format($quantity, 3, '.', ''),
            'reason' => $data['reason'].($data['note'] ? ': '.$data['note'] : ''),
            'created_at' => now(),
        ]);

        $wastage = AccountingAccount::query()
            ->where('tenant_id', $batch->tenant_id)
            ->where('branch_id', $batch->branch_id)
            ->where('subtype', 'wastage')
            ->first();
        $expense = AccountingAccount::query()
            ->where('tenant_id', $batch->tenant_id)
            ->where('branch_id', $batch->branch_id)
            ->where('subtype', 'expense')
            ->first();
        if ($wastage && $expense) {
            $amount = number_format($quantity * (float) ($batch->cost_per_unit ?? 0), 2, '.', '');
            $accounting->post($batch->tenant_id, $batch->branch_id, $request->user()->id,
                'wastage', $batch->id, 'Wastage for '.$batch->batch_no, [
                    ['account_id' => $wastage->id, 'debit' => $amount],
                    ['account_id' => $expense->id, 'credit' => $amount],
                ]);
        }

        return back()->with('success', __('Wastage recorded.'));
    }
}
