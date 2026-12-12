<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\TenantContext;
use App\Support\Display;
use App\Support\Money;
use Inertia\Inertia;
use Inertia\Response;

class SaleController extends Controller
{
    public function index(TenantContext $context): Response
    {
        $tenant = $context->tenantOrFail();
        $display = Display::current();

        return Inertia::render('sales/index', [
            'currencyCode' => $tenant->currency_code,
            'branchName' => $context->branch()?->name,
            'sales' => Sale::query()
                ->whereIn('branch_id', $context->branchIds())
                ->with('branch')
                ->withCount('items')
                ->orderByDesc('sold_at')
                ->paginate(20)
                ->through(fn (Sale $sale): array => [
                    'uuid' => $sale->uuid,
                    'invoice_no' => $sale->invoice_no,
                    'sold_at' => $display->dateTime($sale->sold_at, $context->timezone()),
                    'branch' => $sale->branch->name,
                    'items_count' => $sale->items_count,
                    'total_paisa' => Money::toPaisa($sale->total),
                    'status' => $sale->status,
                ]),
        ]);
    }
}
