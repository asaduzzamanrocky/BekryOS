<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\StoreLogo;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CashShift;
use App\Models\ProductBranchPrice;
use App\Models\Sale;
use App\Models\Tenant;
use App\Rules\SafeSvg;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Inertia\Inertia;

class BusinessSettingsController extends Controller
{
    public const CURRENCIES = ['BDT', 'INR', 'USD', 'EUR', 'GBP'];

    /** Past invoices are in the old currency, so it is fixed after the first sale. */
    public static function currencyLocked(Tenant $tenant): bool
    {
        return Sale::query()->where('tenant_id', $tenant->getKey())->exists()
            || CashShift::query()->where('tenant_id', $tenant->getKey())->exists();
    }

    public function update(Request $request, TenantContext $context): RedirectResponse
    {
        $tenant = $context->tenantOrFail();
        $currencies = self::currencyLocked($tenant) ? [$tenant->currency_code] : self::CURRENCIES;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('tenants', 'name')->ignore($tenant->getKey())],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'bin_number' => ['nullable', 'string', 'max:50'],
            'currency_code' => ['required', Rule::in($currencies)],
            'timezone' => ['required', 'timezone:all'],
        ]);

        DB::transaction(function () use ($tenant, $data): void {
            $tenant->fill([
                'name' => $data['name'],
                'currency_code' => $data['currency_code'],
                'timezone' => $data['timezone'],
            ]);

            if ($tenant->isDirty('currency_code')) {
                ProductBranchPrice::query()->update(['currency_code' => $data['currency_code']]);
            }

            if ($tenant->isDirty('timezone')) {
                Branch::query()->update(['timezone' => $data['timezone']]);
            }

            $tenant->save();
            $tenant->settings->fill([
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'bin_number' => $data['bin_number'] ?? null,
            ])->save();
        });

        return $this->saved();
    }

    public function storeLogo(Request $request, TenantContext $context, StoreLogo $storeLogo): RedirectResponse
    {
        $request->validate([
            'logo' => [
                'bail',
                'required',
                File::types(['png', 'jpg', 'jpeg', 'webp', 'svg'])->max('2mb'),
                new SafeSvg,
                // A tiny file can still describe a picture too large to process.
                function (string $attribute, UploadedFile $value, Closure $fail): void {
                    $size = @getimagesize((string) $value->getRealPath());

                    if (! SafeSvg::isSvg($value) && ($size === false || $size[0] > 4000 || $size[1] > 4000)) {
                        $fail(__('The logo must be a picture no larger than 4000 × 4000 pixels.'));
                    }
                },
            ],
        ]);

        $storeLogo->handle($context->tenantOrFail(), $request->file('logo'));

        return $this->saved();
    }

    public function destroyLogo(TenantContext $context, StoreLogo $storeLogo): RedirectResponse
    {
        $storeLogo->remove($context->tenantOrFail());

        return $this->saved();
    }

    public function updateTax(Request $request, TenantContext $context): RedirectResponse
    {
        $data = $request->validate([
            'vat_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'prices_include_vat' => ['required', 'boolean'],
        ]);

        $context->tenantOrFail()->settings->fill($data)->save();

        return $this->saved();
    }

    private function saved(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Settings saved')]);

        return back();
    }
}
