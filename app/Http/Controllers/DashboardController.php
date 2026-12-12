<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\TenantContext;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(TenantContext $context): Response
    {
        $tenant = $context->tenantOrFail();
        $branch = $context->branchOrFail();
        $localNow = now($branch->timezone);
        $dayStart = $localNow->copy()->startOfDay()->utc();
        $dayEnd = $localNow->copy()->endOfDay()->utc();
        $todaySales = Sale::query()
            ->where('branch_id', $branch->getKey())
            ->whereBetween('sold_at', [$dayStart, $dayEnd])
            ->get(['total']);
        $topProducts = SaleItem::query()
            ->select(['product_id', 'product_name'])
            ->selectRaw('SUM(quantity) AS quantity, SUM(line_total) AS revenue')
            ->where('branch_id', $branch->getKey())
            ->whereHas('sale', fn (Builder $query) => $query
                ->whereBetween('sold_at', [$dayStart, $dayEnd]))
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('quantity')
            ->limit(5)
            ->get()
            ->map(fn (SaleItem $item): array => [
                'name' => $item->product_name,
                'quantity' => (int) $item->quantity,
                'revenue_paisa' => Money::toPaisa(
                    (string) $item->getAttribute('revenue'),
                ),
            ])
            ->values();
        $recentSales = Sale::query()
            ->where('branch_id', $branch->getKey())
            ->withCount('items')
            ->orderByDesc('sold_at')
            ->limit(5)
            ->get()
            ->map(fn (Sale $sale): array => [
                'uuid' => $sale->uuid,
                'invoice_no' => $sale->invoice_no,
                'total_paisa' => Money::toPaisa($sale->total),
                'sold_at' => $sale->sold_at
                    ->timezone($branch->timezone)
                    ->format('M j, Y g:i A'),
                'items_count' => $sale->items_count,
            ])
            ->values();

        return Inertia::render('dashboard', [
            'currencyCode' => $tenant->currency_code,
            'todaySalesPaisa' => $todaySales->sum(
                fn (Sale $sale): int => Money::toPaisa($sale->total),
            ),
            'salesToday' => $todaySales->count(),
            'topProducts' => $topProducts,
            'recentSales' => $recentSales,
        ]);
    }
}
