<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\TenantContext;
use App\Support\Money;
use Inertia\Inertia;
use Inertia\Response;

class SaleController extends Controller
{
    public function index(TenantContext $context): Response
    {
        $tenant = $context->tenantOrFail();
        $branch = $context->branchOrFail();

        return Inertia::render('sales/index', [
            'currencyCode' => $tenant->currency_code,
            'branchName' => $branch->name,
            'sales' => Sale::query()
                ->where('branch_id', $branch->getKey())
                ->withCount('items')
                ->orderByDesc('sold_at')
                ->paginate(20)
                ->through(fn (Sale $sale): array => [
                    'uuid' => $sale->uuid,
                    'invoice_no' => $sale->invoice_no,
                    'sold_at' => $sale->sold_at
                        ->timezone($branch->timezone)
                        ->format('M j, Y g:i A'),
                    'items_count' => $sale->items_count,
                    'total_paisa' => Money::toPaisa($sale->total),
                    'status' => $sale->status,
                ]),
        ]);
    }
}
