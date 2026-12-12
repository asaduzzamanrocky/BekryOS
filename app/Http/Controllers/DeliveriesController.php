<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use App\Models\DeliveryRider;
use App\Services\Accounting;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeliveriesController extends Controller
{
    public function index(TenantContext $context): Response
    {
        $branch = $context->branchOrFail();
        $orders = DeliveryOrder::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->where('branch_id', $branch->id)
            ->with(['rider', 'zone', 'sale'])
            ->latest()
            ->get();

        return Inertia::render('deliveries/index', [
            'orders' => $orders,
            'riders' => DeliveryRider::query()
                ->where('tenant_id', $context->tenantOrFail()->id)
                ->where('branch_id', $branch->id)
                ->where('is_active', true)
                ->get(['id', 'name', 'phone']),
        ]);
    }

    public function updateStatus(Request $request, TenantContext $context, DeliveryOrder $order)
    {
        abort_unless($order->tenant_id === $context->tenantOrFail()->id
            && $order->branch_id === $context->branchOrFail()->id, 404);
        $data = $request->validate([
            'status' => ['required', 'in:pending,preparing,ready,out_for_delivery,delivered,returned,cancelled'],
            'rider_id' => ['nullable', 'integer'],
            'courier_name' => ['nullable', 'string', 'max:100'],
            'tracking_id' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $order->update(array_filter([
            'status' => $data['status'],
            'rider_id' => $data['rider_id'] ?? null,
            'courier_name' => $data['courier_name'] ?? null,
            'tracking_id' => $data['tracking_id'] ?? null,
        ], fn ($value) => $value !== null));
        $order->history()->create([
            'changed_by' => $request->user()->id,
            'status' => $data['status'],
            'note' => $data['note'] ?? null,
            'created_at' => now(),
        ]);

        return back()->with('success', __('Delivery status updated.'));
    }

    public function settleCod(Request $request, TenantContext $context, DeliveryOrder $order, Accounting $accounting)
    {
        abort_unless($order->tenant_id === $context->tenantOrFail()->id
            && $order->branch_id === $context->branchOrFail()->id, 404);
        if ($order->cod_settled_at !== null) {
            return back()->with('error', __('COD has already been settled.'));
        }

        $order->update(['cod_settled_at' => now()]);
        $cash = \App\Models\AccountingAccount::query()
            ->where('tenant_id', $order->tenant_id)
            ->where('branch_id', $order->branch_id)
            ->where('subtype', 'cash')
            ->first();
        $cod = \App\Models\AccountingAccount::query()
            ->where('tenant_id', $order->tenant_id)
            ->where('branch_id', $order->branch_id)
            ->where('subtype', 'payable')
            ->first();

        if ($cash && $cod && (float) $order->cod_amount > 0) {
            $amount = number_format((float) $order->cod_amount, 2, '.', '');
            $accounting->post($order->tenant_id, $order->branch_id, $request->user()->id,
                'cod_settlement', $order->id, 'COD settlement for delivery #'.$order->id, [
                    ['account_id' => $cash->id, 'debit' => $amount],
                    ['account_id' => $cod->id, 'credit' => $amount],
                ]);
        }

        return back()->with('success', __('COD settled.'));
    }
}
