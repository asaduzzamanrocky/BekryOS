<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Sales\CheckoutSale;
use App\Http\Controllers\Controller;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function store(Request $request, TenantContext $context, CheckoutSale $checkout): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'discount_paisa' => ['sometimes', 'required', 'integer', 'min:0', 'max:999999999999'],
            'cash_tendered_paisa' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ]);

        $receipt = $checkout->handle(
            $validated['items'],
            (int) ($validated['discount_paisa'] ?? 0),
            (int) $validated['cash_tendered_paisa'],
            $context,
        );

        return response()->json($receipt, JsonResponse::HTTP_CREATED);
    }
}
