<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\TenantContext;
use Illuminate\View\View;

class PosReceiptController extends Controller
{
    public function show(TenantContext $context, string $uuid): View
    {
        $branch = $context->branchOrFail();
        $sale = Sale::query()
            ->where('branch_id', $branch->getKey())
            ->where('uuid', $uuid)
            ->with([
                'tenant',
                'branch',
                'items' => fn ($query) => $query->orderBy('id'),
                'payments',
            ])
            ->firstOrFail();

        return view('pos.receipt', [
            'sale' => $sale,
            'timezone' => $branch->timezone,
        ]);
    }
}
