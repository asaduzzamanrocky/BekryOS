<?php

namespace App\Http\Controllers\Settings;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchSetting;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class BranchController extends Controller
{
    private const DETAILS = ['address', 'phone', 'opening_hours', 'receipt_header', 'receipt_footer'];

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $data = $this->validated($request, $context);

        DB::transaction(function () use ($data, $context): void {
            $branch = Branch::create([
                'name' => $data['name'],
                'code' => $data['code'],
                'timezone' => $context->tenantOrFail()->timezone,
            ]);
            $this->saveDetails($branch, $data);
        });

        return $this->done(__('Branch added'));
    }

    public function update(Request $request, TenantContext $context, Branch $branch): RedirectResponse
    {
        $data = $this->validated($request, $context, $branch);

        if ($data['code'] !== $branch->code && $branch->sales()->exists()) {
            throw ValidationException::withMessages([
                'code' => __('The code cannot change after the branch has made a sale, because invoice numbers use it.'),
            ]);
        }

        DB::transaction(function () use ($branch, $data): void {
            $branch->update(['name' => $data['name'], 'code' => $data['code']]);
            $this->saveDetails($branch, $data);
        });

        return $this->done(__('Branch updated'));
    }

    public function updateReceipt(Request $request, Branch $branch): RedirectResponse
    {
        $data = $request->validate([
            'paper_width' => ['required', 'integer', Rule::in(BranchSetting::PAPER_WIDTHS)],
            'receipt_language' => ['required', Rule::in(BranchSetting::RECEIPT_LANGUAGES)],
            'show_logo' => ['required', 'boolean'],
            'show_vat' => ['required', 'boolean'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'paper_preset' => ['sometimes', Rule::in(BranchSetting::PAPER_PRESETS)],
            'paper_width_mm' => ['sometimes', 'nullable', 'numeric', 'min:58', 'max:300'],
            'paper_height_mm' => ['sometimes', 'nullable', 'numeric', 'min:100', 'max:500'],
            'paper_margin_mm' => ['sometimes', 'numeric', 'min:0', 'max:20'],
            'font_size' => ['sometimes', Rule::in(['s','m','l'])],
            'logo_size' => ['sometimes', Rule::in(['s','m','l'])],
            'copies' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'auto_print' => ['sometimes', 'boolean'],
            'characters_per_line' => ['sometimes', 'integer', 'min:20', 'max:100'],
        ]);
        $branch->settings->fill([...$data, 'receipt_footer' => $data['receipt_footer'] ?? null])->save();

        return $this->done(__('Settings saved'));
    }

    public function updatePayments(Request $request, Branch $branch): RedirectResponse
    {
        $rules = ['methods' => ['required', 'array']];
        $names = [];

        foreach (PaymentMethod::cases() as $method) {
            $key = "methods.{$method->value}";
            $rules[$key] = ['required', 'array'];
            $rules["{$key}.enabled"] = ['required', 'boolean'];

            if ($method->isMobileWallet()) {
                $rules["{$key}.number"] = [
                    'nullable', "required_if_accepted:{$key}.enabled", 'string', 'regex:/^01[3-9]\d{8}$/',
                ];
                $rules["{$key}.account_type"] = ['required', Rule::in(['merchant', 'personal'])];
                $names["{$key}.number"] = __(':method number', ['method' => $method->label()]);
            }
        }

        $data = $request->validate($rules, [
            'methods.*.number.regex' => __('Enter an 11-digit mobile number, for example 01712345678.'),
            'methods.*.number.required_if_accepted' => __('Enter the number customers pay to.'),
        ], $names);
        $methods = [];

        foreach (PaymentMethod::cases() as $method) {
            $row = $data['methods'][$method->value];
            $methods[$method->value] = [
                'enabled' => (bool) $row['enabled'],
                ...($method->isMobileWallet() ? [
                    'number' => $row['number'] ?? null,
                    'account_type' => $row['account_type'],
                ] : []),
            ];
        }

        if (! in_array(true, array_column($methods, 'enabled'), true)) {
            throw ValidationException::withMessages([
                'methods' => __('Keep at least one payment method on.'),
            ]);
        }

        $branch->settings->fill(['payment_methods' => $methods])->save();

        return $this->done(__('Settings saved'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, TenantContext $context, ?Branch $branch = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required', 'string', 'max:10', 'regex:/^[A-Z0-9]+$/',
                Rule::unique('branches', 'code')
                    ->where('tenant_id', $context->tenantOrFail()->getKey())
                    ->ignore($branch?->getKey()),
            ],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'opening_hours' => ['nullable', 'string', 'max:255'],
            'receipt_header' => ['nullable', 'string', 'max:500'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
        ], ['code.regex' => __('Use capital letters and numbers only, for example BR01.')]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveDetails(Branch $branch, array $data): void
    {
        $details = [];

        foreach (self::DETAILS as $field) {
            $details[$field] = $data[$field] ?? null;
        }

        $branch->settings->fill($details)->save();
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
