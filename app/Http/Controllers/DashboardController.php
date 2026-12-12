<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\ProductionBatch;
use App\Models\CashShift;
use App\Models\DeliveryOrder;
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
        $yesterdayStart = $localNow->copy()->subDay()->startOfDay()->utc();
        $yesterdayEnd = $localNow->copy()->subDay()->endOfDay()->utc();
        $yesterdaySalesPaisa = Sale::query()
            ->whereIn('branch_id', $branchIds)
            ->whereBetween('sold_at', [$yesterdayStart, $yesterdayEnd])
            ->get(['total'])
            ->sum(fn (Sale $sale): int => Money::toPaisa($sale->total));
        $hourlySales = Sale::query()
            ->whereIn('branch_id', $branchIds)
            ->whereBetween('sold_at', [$dayStart, $dayEnd])
            ->get(['total', 'sold_at'])
            ->groupBy(fn (Sale $sale): int => $sale->sold_at->setTimezone($context->timezone())->hour)
            ->map(fn ($sales): int => $sales->sum(fn (Sale $sale): int => Money::toPaisa($sale->total)))
            ->all();
        $expiredCount = ProductionBatch::query()
            ->whereIn('branch_id', $branchIds)
            ->where('quantity_remaining', '>', 0)
            ->where('expires_at', '<=', $localNow)
            ->count();
        $todayExpiryCount = ProductionBatch::query()
            ->whereIn('branch_id', $branchIds)
            ->where('quantity_remaining', '>', 0)
            ->whereBetween('expires_at', [$localNow->copy()->startOfDay()->utc(), $localNow->copy()->endOfDay()->utc()])
            ->count();
        $tomorrowExpiryCount = ProductionBatch::query()
            ->whereIn('branch_id', $branchIds)
            ->where('quantity_remaining', '>', 0)
            ->whereBetween('expires_at', [
                $localNow->copy()->addDay()->startOfDay()->utc(),
                $localNow->copy()->addDay()->endOfDay()->utc(),
            ])
            ->count();
        $openShift = CashShift::query()
            ->whereIn('branch_id', $branchIds)
            ->where('status', CashShift::OPEN)
            ->with('opener')
            ->latest('opened_at')
            ->first();
        $deliveries = DeliveryOrder::query()
            ->whereIn('branch_id', $branchIds)
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->get(['status', 'cod_amount', 'cod_settled_at']);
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
            'yesterdaySalesPaisa' => $yesterdaySalesPaisa,
            'hourlySalesPaisa' => array_map(
                fn (int $hour): int => $hourlySales[$hour] ?? 0,
                range(0, 23),
            ),
            'expiry' => [
                'expired' => $expiredCount,
                'today' => $todayExpiryCount,
                'tomorrow' => $tomorrowExpiryCount,
            ],
            'openShift' => $openShift ? [
                'cashier' => $openShift->opener->name,
                'opened_at' => $display->dateTime($openShift->opened_at, $context->timezone()),
            ] : null,
            'deliveriesToday' => [
                'count' => $deliveries->count(),
                'outstanding_cod_paisa' => $deliveries
                    ->whereNull('cod_settled_at')
                    ->sum(fn (DeliveryOrder $order): int => Money::toPaisa($order->cod_amount)),
            ],
        ]);
    }
}
