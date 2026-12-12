<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\Branch;
use App\Models\PaymentMethod;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PaymentMethodsController extends Controller
{
    public function index(Request $request, TenantContext $context): Response
    {
        $tenant = $context->tenantOrFail();
        $branches = $context->branches()->map(fn (Branch $branch): array => $branch->only(['id', 'name']))->values();
        $branchId = $request->integer('branch', (int) ($branches->first()['id'] ?? 0));
        abort_unless($branches->contains(fn (array $branch): bool => $branch['id'] === $branchId), 404);
        $methods = PaymentMethod::query()
            ->where('tenant_id', $tenant->id)
            ->when($request->filled('search'), fn (Builder $query) => $query->where(
                fn (Builder $q) => $q->where('name_en', 'like', '%'.$request->string('search').'%')
                    ->orWhere('name_bn', 'like', '%'.$request->string('search').'%')
                    ->orWhere('code', 'like', '%'.$request->string('search').'%'),
            ))
            ->with(['branches' => fn ($query) => $query->where('branches.id', $branchId)])
            ->orderBy('sort_order')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('payment-methods/index', [
            'methods' => $methods,
            'branches' => $branches,
            'selectedBranchId' => $branchId,
            'filters' => $request->only(['search']),
            'accounts' => AccountingAccount::query()
                ->where('tenant_id', $tenant->id)
                ->where(fn (Builder $query) => $query->whereNull('branch_id')->orWhere('branch_id', $branchId))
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
            'wallet_number' => [Rule::requiredIf($request->input('type') === 'mobile_wallet'), 'nullable', 'string', 'max:30', 'regex:/^01[3-9]\d{8}$/'],
            'account_kind' => [Rule::requiredIf($request->input('type') === 'mobile_wallet'), 'nullable', Rule::in(['personal', 'agent', 'merchant'])],
            'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'customer_pays_fee' => ['boolean'],
            'requires_trx_id' => ['boolean'],
            'accounting_account_id' => ['required', 'integer'],
            'icon' => ['nullable', 'image', 'max:2048'],
            'qr' => ['nullable', 'image', 'max:2048'],
            'branch_id' => ['required', 'integer'],
        ]);
        $branch = $context->branches()->firstWhere('id', (int) $data['branch_id']);
        abort_unless($branch, 404);
        $this->assertAccountInBranch($data['accounting_account_id'] ?? null, $context, $branch->id);

        DB::transaction(function () use ($request, $data, $context, $branch): void {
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
                'sort_order' => PaymentMethod::where('tenant_id', $context->tenantOrFail()->id)->max('sort_order') + 1,
                'is_system' => false,
                'is_active' => true,
                'icon_path' => $request->file('icon')?->store('payment-icons', 'public'),
                'qr_path' => $request->file('qr')?->store('payment-qr', 'public'),
            ]);
            $method->branches()->syncWithoutDetaching([
                $branch->id => [
                    'is_active' => true,
                    'wallet_number_override' => $data['wallet_number'] ?? null,
                ],
            ]);
        });

        return back()->with('success', __('Payment method saved.'));
    }

    public function update(Request $request, TenantContext $context, PaymentMethod $method)
    {
        abort_unless($method->tenant_id === $context->tenantOrFail()->id, 404);
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:100'],
            'name_bn' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['cash', 'card', 'mobile_wallet', 'bank', 'credit'])],
            'wallet_number' => [Rule::requiredIf($request->input('type') === 'mobile_wallet'), 'nullable', 'string', 'max:30', 'regex:/^01[3-9]\d{8}$/'],
            'account_kind' => [Rule::requiredIf($request->input('type') === 'mobile_wallet'), 'nullable', Rule::in(['personal', 'agent', 'merchant'])],
            'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'customer_pays_fee' => ['boolean'],
            'requires_trx_id' => ['boolean'],
            'accounting_account_id' => ['required', 'integer'],
            'is_active' => ['boolean'],
            'icon' => ['nullable', 'image', 'max:2048'],
            'qr' => ['nullable', 'image', 'max:2048'],
            'branch_id' => ['required', 'integer'],
            'wallet_number_override' => ['nullable', 'string', 'max:30'],
        ]);
        $branch = $context->branches()->firstWhere('id', (int) $data['branch_id']);
        abort_unless($branch, 404);
        $this->assertAccountInBranch($data['accounting_account_id'] ?? null, $context, $branch->id);
        $methodData = $data;
        unset($methodData['branch_id'], $methodData['wallet_number_override'], $methodData['is_active']);
        $method->update([...$methodData,
            'icon_path' => $request->file('icon')?->store('payment-icons', 'public') ?? $method->icon_path,
            'qr_path' => $request->file('qr')?->store('payment-qr', 'public') ?? $method->qr_path,
        ]);
        $method->branches()->syncWithoutDetaching([
            $branch->id => [
                'is_active' => (bool) ($data['is_active'] ?? true),
                'wallet_number_override' => $data['wallet_number_override'] ?? null,
            ],
        ]);

        return back()->with('success', __('Payment method updated.'));
    }

    public function reorder(Request $request, TenantContext $context)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:25'],
            'ids.*' => ['required', 'integer', 'distinct'],
            'start_index' => ['required', 'integer', 'min:0'],
        ]);
        $tenantId = $context->tenantOrFail()->id;
        abort_unless(PaymentMethod::query()->where('tenant_id', $tenantId)->whereIn('id', $data['ids'])->count() === count($data['ids']), 404);
        DB::transaction(function () use ($data, $tenantId): void {
            foreach (array_values($data['ids']) as $index => $id) {
                PaymentMethod::where('tenant_id', $tenantId)
                    ->whereKey($id)
                    ->update(['sort_order' => $data['start_index'] + $index]);
            }
        });

        return back();
    }

    private function assertAccountInBranch(int|string|null $accountId, TenantContext $context, int $branchId): void
    {
        if ($accountId === null || $accountId === '') {
            throw ValidationException::withMessages(['accounting_account_id' => __('Choose a valid account.')]);
        }

        $valid = AccountingAccount::query()
            ->where('tenant_id', $context->tenantOrFail()->id)
            ->whereKey($accountId)
            ->where(fn (Builder $query) => $query->whereNull('branch_id')->orWhere('branch_id', $branchId))
            ->where('is_active', true)
            ->exists();
        if (! $valid) {
            throw ValidationException::withMessages(['accounting_account_id' => __('Choose a valid account.')]);
        }
    }
}
