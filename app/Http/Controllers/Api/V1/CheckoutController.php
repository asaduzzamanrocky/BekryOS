<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Sales\CheckoutSale;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Rules\Phone;
use App\Services\TenantContext;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function store(Request $request, TenantContext $context, CheckoutSale $checkout): JsonResponse
    {
        $method = PaymentMethod::tryFrom((string) $request->input('payment_method', PaymentMethod::Cash->value));
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'discount_paisa' => ['sometimes', 'required', 'integer', 'min:0', 'max:999999999999'],
            'payment_method' => ['sometimes', Rule::enum(PaymentMethod::class)],
            'payment_reference' => [
                Rule::requiredIf($method?->isMobileWallet() === true),
                'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9\- ]+$/',
            ],
            'cash_tendered_paisa' => [
                Rule::requiredIf($method === PaymentMethod::Cash),
                'integer', 'min:0', 'max:999999999999',
            ],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:30', new Phone],
        ], [
            'payment_reference.required' => __('Enter the TrxID from the customer’s payment.'),
        ]);

        $receipt = $checkout->handle(
            $request->user(),
            $validated['items'],
            (int) ($validated['discount_paisa'] ?? 0),
            (int) ($validated['cash_tendered_paisa'] ?? 0),
            $context,
            $method ?? PaymentMethod::Cash,
            $validated['payment_reference'] ?? null,
            $validated['customer_name'] ?? null,
            PhoneNumber::normalize($validated['customer_phone'] ?? null),
        );

        return response()->json($receipt, JsonResponse::HTTP_CREATED);
    }
}
