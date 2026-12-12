<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\TenantContext;
use Illuminate\View\View;

class PosReceiptController extends Controller
{
    public function show(TenantContext $context, string $uuid): View
    {
        $sale = Sale::query()
            ->whereIn('branch_id', $context->branchIds())
            ->where('uuid', $uuid)
            ->with([
                'branch.settings',
                'tenant.settings',
                'items' => fn ($query) => $query->orderBy('id'),
                'payments',
            ])
            ->firstOrFail();

        return view('pos.receipt', [
            'sale' => $sale,
            'timezone' => $sale->branch->timezone,
        ]);
    }
}
