<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Sales\CheckoutSale;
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
        $methodCode = (string) $request->input('payment_method', 'cash');
        $orderType = (string) $request->input('order_type', 'walk_in');
        $paymentMode = (string) $request->input('payment_mode', 'paid');
        $isCod = $orderType === 'delivery' && $paymentMode === 'cod';
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'discount_paisa' => ['sometimes', 'required', 'integer', 'min:0', 'max:999999999999'],
            'payment_method' => ['sometimes', 'string', 'max:30'],
            'payment_reference' => [
                'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9\- ]+$/',
            ],
            'sender_number' => ['nullable', 'string', 'max:30', new Phone],
            'cash_tendered_paisa' => [
                Rule::requiredIf(fn (): bool => $methodCode === 'cash' && ! $isCod && ! $request->filled('payments')),
                'integer', 'min:0', 'max:999999999999',
            ],
            'customer_name' => [Rule::requiredIf(fn (): bool => $orderType === 'delivery'), 'nullable', 'string', 'max:100'],
            'customer_phone' => [Rule::requiredIf(fn (): bool => $orderType === 'delivery'), 'nullable', 'string', 'max:30', new Phone],
            'order_type' => ['sometimes', Rule::in(['walk_in', 'pickup', 'delivery'])],
            'delivery_address' => [Rule::requiredIf(fn (): bool => $orderType === 'delivery'), 'nullable', 'string', 'max:500'],
            'delivery_zone_id' => [Rule::requiredIf(fn (): bool => $orderType === 'delivery'), 'nullable', 'integer'],
            'delivery_scheduled_at' => [Rule::requiredIf(fn (): bool => $orderType === 'delivery'), 'nullable', 'date'],
            'delivery_time_slot' => [Rule::requiredIf(fn (): bool => $orderType === 'delivery'), 'nullable', 'string', 'max:100'],
            'delivery_note' => ['nullable', 'string', 'max:500'],
            'payment_mode' => ['sometimes', Rule::in(['paid', 'cod'])],
            'send_sms' => ['sometimes', 'boolean'],
            'sms_phone' => ['nullable', 'string', 'max:30', new Phone],
            'payments' => [Rule::prohibitedIf(fn (): bool => $isCod), 'sometimes', 'array', 'min:2', 'max:10'],
            'payments.*.method' => ['required', 'string', 'max:30'],
            'payments.*.amount_paisa' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'payments.*.reference' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9\- ]+$/'],
            'payments.*.sender_number' => ['nullable', 'string', 'max:30', new Phone],
        ], [
            'payment_reference.required' => __('Enter the TrxID from the customer’s payment.'),
        ]);

        $receipt = $checkout->handle(
            $request->user(),
            $validated['items'],
            (int) ($validated['discount_paisa'] ?? 0),
            (int) ($validated['cash_tendered_paisa'] ?? 0),
            $context,
            $methodCode,
            $validated['payment_reference'] ?? null,
            PhoneNumber::normalize($validated['sender_number'] ?? null),
            $validated['customer_name'] ?? null,
            PhoneNumber::normalize($validated['customer_phone'] ?? null),
            [
                'order_type' => $validated['order_type'] ?? 'walk_in',
                'address' => $validated['delivery_address'] ?? null,
                'zone_id' => $validated['delivery_zone_id'] ?? null,
                'scheduled_at' => $validated['delivery_scheduled_at'] ?? null,
                'time_slot' => $validated['delivery_time_slot'] ?? null,
                'note' => $validated['delivery_note'] ?? null,
                'payment_mode' => $validated['payment_mode'] ?? 'paid',
            ],
            (bool) ($validated['send_sms'] ?? true),
            PhoneNumber::normalize($validated['sms_phone'] ?? null),
            $validated['payments'] ?? [],
        );

        return response()->json($receipt, JsonResponse::HTTP_CREATED);
    }
}
