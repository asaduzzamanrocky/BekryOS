<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\PrintDocuments;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PosReceiptController extends Controller
{
    /** A page of its own for links, or only the data for the receipt popup. */
    public function show(Request $request, TenantContext $context, PrintDocuments $documents, string $uuid): Response|JsonResponse
    {
        $sale = Sale::query()
            ->whereIn('branch_id', $context->branchIds())
            ->where('uuid', $uuid)
            ->firstOrFail();
        $print = $documents->sale($sale);

        return $request->expectsJson()
            ? response()->json($print)
            : Inertia::render('print', [...$print, 'back' => $request->user()->can('view-reports') ? '/sales' : '/pos']);
    }
}
