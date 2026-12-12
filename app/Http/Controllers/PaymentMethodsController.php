<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\Branch;
use App\Models\PaymentMethod;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaymentMethodsController extends Controller
{
    public function index(TenantContext $context): Response
    {
        $tenant = $context->tenantOrFail();
        $branches = $context->branches()->map(fn (Branch $branch): array => $branch->only(['id', 'name']))->values();
        $methods = PaymentMethod::query()
            ->where('tenant_id', $tenant->id)
            ->with(['branches:id,name'])
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('payment-methods/index', [
            'methods' => $methods,
            'branches' => $branches,
            'accounts' => AccountingAccount::query()
                ->where('tenant_id', $tenant->id)
                ->whereIn('branch_id', $branches->pluck('id'))
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request, TenantContext $context)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'regex:/^[a-z0-9_]+$/', Rule::unique('payment_methods', 'code')->where('tenant_id', $context->tenantOrFail()->id)],
            'name_en' => ['required', 'string', 'max:100'],
            'name_bn' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['cash', 'card', 'mobile_wallet', 'bank', 'credit'])],
            'wallet_number' => ['nullable', 'string', 'max:30'],
            'account_kind' => ['nullable', Rule::in(['personal', 'agent', 'merchant'])],
            'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'customer_pays_fee' => ['boolean'],
            'requires_trx_id' => ['boolean'],
            'accounting_account_id' => ['nullable', 'integer'],
            'icon' => ['nullable', 'image', 'max:2048'],
            'qr' => ['nullable', 'image', 'max:2048'],
            'branch_ids' => ['required', 'array'],
        ]);

        $method = PaymentMethod::create([
            'tenant_id' => $context->tenantOrFail()->id,
            'code' => $data['code'],
            'name_en' => $data['name_en'],
            'name_bn' => $data['name_bn'],
            'type' => $data['type'],
            'wallet_number' => $data['wallet_number'] ?? null,
            'account_kind' => $data['account_kind'] ?? null,
            'fee_percent' => $data['fee_percent'] ?? 0,
            'customer_pays_fee' => (bool) ($data['customer_pays_fee'] ?? false),
            'requires_trx_id' => (bool) ($data['requires_trx_id'] ?? false),
            'accounting_account_id' => $data['accounting_account_id'] ?? null,
            'sort_order' => PaymentMethod::where('tenant_id', $context->tenantOrFail()->id)->count(),
            'is_system' => false,
            'is_active' => true,
            'icon_path' => $request->file('icon')?->store('payment-icons', 'public'),
            'qr_path' => $request->file('qr')?->store('payment-qr', 'public'),
        ]);
        $method->branches()->sync(array_fill_keys(
            array_values(array_intersect($data['branch_ids'], $context->branches()->pluck('id')->all())),
            ['is_active' => true],
        ));

        return back()->with('success', __('Payment method saved.'));
    }

    public function update(Request $request, TenantContext $context, PaymentMethod $method)
    {
        abort_unless($method->tenant_id === $context->tenantOrFail()->id, 404);
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:100'],
            'name_bn' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['cash', 'card', 'mobile_wallet', 'bank', 'credit'])],
            'wallet_number' => ['nullable', 'string', 'max:30'],
            'account_kind' => ['nullable', Rule::in(['personal', 'agent', 'merchant'])],
            'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'customer_pays_fee' => ['boolean'],
            'requires_trx_id' => ['boolean'],
            'accounting_account_id' => ['nullable', 'integer'],
            'is_active' => ['boolean'],
            'icon' => ['nullable', 'image', 'max:2048'],
            'qr' => ['nullable', 'image', 'max:2048'],
            'branch_ids' => ['required', 'array'],
        ]);
        $method->update([...$data,
            'icon_path' => $request->file('icon')?->store('payment-icons', 'public') ?? $method->icon_path,
            'qr_path' => $request->file('qr')?->store('payment-qr', 'public') ?? $method->qr_path,
        ]);
        $method->branches()->sync(array_fill_keys(
            array_values(array_intersect($data['branch_ids'], $context->branches()->pluck('id')->all())),
            ['is_active' => (bool) ($data['is_active'] ?? true)],
        ));
        return back()->with('success', __('Payment method updated.'));
    }

    public function reorder(Request $request, TenantContext $context)
    {
        $data = $request->validate(['ids' => ['required', 'array']]);
        foreach (array_values($data['ids']) as $index => $id) {
            PaymentMethod::where('tenant_id', $context->tenantOrFail()->id)->whereKey($id)->update(['sort_order' => $index]);
        }
        return back();
    }
}
