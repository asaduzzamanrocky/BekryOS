<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\DeliveryOrder;
use App\Models\DeliveryRider;
use App\Models\DeliveryZone;
use App\Services\Accounting;
use App\Services\AccountResolver;
use App\Services\TenantContext;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
            ->with(['rider', 'zone', 'sale', 'history'])
            ->latest()
            ->get();

        return Inertia::render('deliveries/index', [
            'orders' => $orders,
            'riders' => DeliveryRider::query()
                ->where('tenant_id', $context->tenantOrFail()->id)
                ->where('branch_id', $branch->id)
                ->where('is_active', true)
                ->get(['id', 'name', 'phone']),
            'settlementAccounts' => AccountingAccount::query()
                ->where('tenant_id', $context->tenantOrFail()->id)
                ->where('branch_id', $branch->id)
                ->whereIn('subtype', ['cash', 'bank'])
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'name', 'code', 'subtype']),
            'currencyCode' => $context->tenantOrFail()->currency_code,
        ]);
    }

    public function updateStatus(Request $request, TenantContext $context, DeliveryOrder $order)
    {
        abort_unless($order->tenant_id === $context->tenantOrFail()->id
            && $order->branch_id === $context->branchOrFail()->id, 404);
        $data = $request->validate([
            'status' => ['required', 'in:pending,preparing,ready,out_for_delivery,delivered,returned,cancelled'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($data, $order, $request): void {
            $lockedOrder = DeliveryOrder::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status === $data['status']) {
                return;
            }
            $lockedOrder->update(['status' => $data['status']]);
            $lockedOrder->history()->create([
                'changed_by' => $request->user()->id,
                'status' => $data['status'],
                'note' => $data['note'] ?? null,
                'created_at' => now(),
            ]);
        });

        return back()->with('success', __('Delivery status updated.'));
    }

    public function assign(Request $request, TenantContext $context, DeliveryOrder $order)
    {
        abort_unless($order->tenant_id === $context->tenantOrFail()->id
            && $order->branch_id === $context->branchOrFail()->id, 404);

        $data = $request->validate([
            'assignment_type' => ['required', Rule::in(['rider', 'courier'])],
            'rider_id' => [
                Rule::requiredIf(fn (): bool => $request->input('assignment_type') === 'rider'),
                'nullable',
                'integer',
                Rule::exists('delivery_riders', 'id')->where('tenant_id', $context->tenantOrFail()->id)
                    ->where('branch_id', $context->branchOrFail()->id)
                    ->where('is_active', true),
            ],
            'courier_name' => [
                Rule::requiredIf(fn (): bool => $request->input('assignment_type') === 'courier'),
                'nullable',
                'string',
                'max:100',
            ],
            'tracking_id' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($data, $order, $request): void {
            $lockedOrder = DeliveryOrder::query()->lockForUpdate()->findOrFail($order->id);
            $lockedOrder->update([
                'rider_id' => $data['assignment_type'] === 'rider' ? $data['rider_id'] : null,
                'courier_name' => $data['assignment_type'] === 'courier' ? $data['courier_name'] : null,
                'tracking_id' => $data['assignment_type'] === 'courier' ? ($data['tracking_id'] ?? null) : null,
            ]);
            $lockedOrder->history()->create([
                'changed_by' => $request->user()->id,
                'status' => $lockedOrder->status,
                'note' => $data['note'] ?? __('Delivery assignment updated.'),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', __('Delivery assignment updated.'));
    }

    public function riders(TenantContext $context): Response
    {
        $branch = $context->branchOrFail();
        $riders = DeliveryRider::where('tenant_id', $context->tenantOrFail()->id)
            ->where('branch_id', $branch->id)
            ->withCount('deliveries')
            ->get();
        $today = DeliveryOrder::where('tenant_id', $context->tenantOrFail()->id)
            ->where('branch_id', $branch->id)
            ->whereDate('created_at', now())
            ->get()
            ->groupBy('rider_id');

        return Inertia::render('deliveries/riders', [
            'riders' => $riders,
            'today' => $today,
        ]);
    }

    public function storeRider(Request $request, TenantContext $context)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ]);
        DeliveryRider::create([
            'tenant_id' => $context->tenantOrFail()->id,
            'branch_id' => $context->branchOrFail()->id,
            ...$data,
        ]);

        return back()->with('success', __('Rider saved.'));
    }

    public function zones(TenantContext $context): Response
    {
        $branch = $context->branchOrFail();
        $zones = DeliveryZone::where('tenant_id', $context->tenantOrFail()->id)
            ->where('branch_id', $branch->id)
            ->get();
        $slots = DB::table('delivery_time_slots')
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->where('branch_id', $branch->id)
            ->get();

        return Inertia::render('deliveries/zones', ['zones' => $zones, 'slots' => $slots]);
    }

    public function storeZone(Request $request, TenantContext $context)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'charge' => ['required', 'numeric', 'min:0'],
        ]);
        DeliveryZone::create([
            'tenant_id' => $context->tenantOrFail()->id,
            'branch_id' => $context->branchOrFail()->id,
            ...$data,
        ]);

        return back()->with('success', __('Zone saved.'));
    }

    public function storeSlot(Request $request, TenantContext $context)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i'],
        ]);
        DB::table('delivery_time_slots')->insert([
            'tenant_id' => $context->tenantOrFail()->id,
            'branch_id' => $context->branchOrFail()->id,
            ...$data,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', __('Time slot saved.'));
    }

    public function settleCod(
        Request $request,
        TenantContext $context,
        DeliveryOrder $order,
        Accounting $accounting,
        AccountResolver $accounts,
    ) {
        abort_unless($order->tenant_id === $context->tenantOrFail()->id
            && $order->branch_id === $context->branchOrFail()->id, 404);
        $data = $request->validate([
            'account_id' => [
                'required',
                'integer',
                Rule::exists('accounting_accounts', 'id')
                    ->where('tenant_id', $order->tenant_id)
                    ->where('branch_id', $order->branch_id)
                    ->whereIn('subtype', ['cash', 'bank'])
                    ->where('is_active', true),
            ],
        ]);

        DB::transaction(function () use ($data, $order, $request, $accounting, $accounts): void {
            $lockedOrder = DeliveryOrder::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->payment_mode !== 'cod' || Money::toPaisa($lockedOrder->cod_amount) <= 0) {
                throw ValidationException::withMessages([
                    'account_id' => __('This delivery has no COD balance to settle.'),
                ]);
            }
            if ($lockedOrder->cod_settled_at !== null) {
                throw ValidationException::withMessages([
                    'account_id' => __('COD has already been settled.'),
                ]);
            }

            $settlementAccount = AccountingAccount::query()
                ->where('tenant_id', $lockedOrder->tenant_id)
                ->where('branch_id', $lockedOrder->branch_id)
                ->whereIn('subtype', ['cash', 'bank'])
                ->where('is_active', true)
                ->findOrFail($data['account_id']);
            $codAccount = $accounts->codReceivable($lockedOrder->tenant_id, $lockedOrder->branch_id);
            $amount = Money::fromPaisa(Money::toPaisa($lockedOrder->cod_amount));
            $accounting->post(
                $lockedOrder->tenant_id,
                $lockedOrder->branch_id,
                $request->user()->id,
                'cod_settlement',
                $lockedOrder->id,
                'COD settlement for delivery #'.$lockedOrder->id,
                [
                    ['account_id' => $settlementAccount->id, 'debit' => $amount],
                    ['account_id' => $codAccount->id, 'credit' => $amount],
                ],
            );
            $lockedOrder->update(['cod_settled_at' => now()]);
        });

        return back()->with('success', __('COD settled.'));
    }
}
