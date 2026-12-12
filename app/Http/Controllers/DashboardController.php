<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\TenantContext;
use App\Support\Display;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class DashboardController extends Controller
{
    public function index(Request $request, TenantContext $context): Response|SymfonyResponse
    {
        if (! $request->user()->can('view-reports')) {
            return Inertia::location(route('pos', absolute: false));
        }

        $tenant = $context->tenantOrFail();
        $display = Display::current();
        $branchIds = $context->branchIds();
        $localNow = now($context->timezone());
        $dayStart = $localNow->copy()->startOfDay()->utc();
        $dayEnd = $localNow->copy()->endOfDay()->utc();
        $todaySales = Sale::query()
            ->whereIn('branch_id', $branchIds)
            ->whereBetween('sold_at', [$dayStart, $dayEnd])
            ->get(['total']);
        $topProducts = SaleItem::query()
            ->select(['product_id', 'product_name'])
            ->selectRaw('SUM(quantity) AS quantity, SUM(line_total) AS revenue')
            ->whereIn('branch_id', $branchIds)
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
            ->whereIn('branch_id', $branchIds)
            ->withCount('items')
            ->orderByDesc('sold_at')
            ->limit(5)
            ->get()
            ->map(fn (Sale $sale): array => [
                'uuid' => $sale->uuid,
                'invoice_no' => $sale->invoice_no,
                'total_paisa' => Money::toPaisa($sale->total),
                'sold_at' => $display->dateTime($sale->sold_at, $context->timezone()),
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
