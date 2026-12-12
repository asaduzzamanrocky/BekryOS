<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod as ConfiguredPaymentMethod;
use App\Models\Sale;
use App\Rules\Phone;
use App\Services\SmsSender;
use App\Services\TenantContext;
use App\Support\Display;
use App\Support\Money;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Finished sales at the counter: look one up, print it again, text it. */
class PosSaleController extends Controller
{
    public function __construct(private TenantContext $context) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:40']]);
        $display = Display::current();
        $timezone = $this->context->branchOrFail()->timezone;

        return response()->json([
            'sales' => $this->visible($request)
                ->when($data['search'] ?? null, fn (Builder $query, string $search) => $query
                    ->where('invoice_no', 'like', '%'.addcslashes($search, '%_\\').'%'))
                ->with(['payments', 'deliveryOrder'])
                ->withCount('items')
                ->latest('id')
                ->limit(20)
                ->get()
                ->map(fn (Sale $sale): array => [
                    'uuid' => $sale->uuid,
                    'invoice_no' => $sale->invoice_no,
                    'sold_at' => $display->dateTime($sale->sold_at, $timezone),
                    'items_count' => $sale->items_count,
                    'total_paisa' => Money::toPaisa($sale->total),
                    'method' => $this->paymentLabel(
                        $sale->tenant_id,
                        (string) ($sale->payments->first()?->method
                            ?? ($sale->deliveryOrder?->payment_mode === 'cod' ? 'cod' : '')),
                    ),
                ]),
        ]);
    }

    public function sms(Request $request, SmsSender $sms, string $uuid): JsonResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:30', new Phone]]);
        $sale = $this->visible($request)->where('uuid', $uuid)->firstOrFail();

        if ($sms->saleReceipt($sale, PhoneNumber::normalize($data['phone'])) === null) {
            throw ValidationException::withMessages(['phone' => __('SMS receipts are switched off.')]);
        }

        return response()->json(status: JsonResponse::HTTP_ACCEPTED);
    }

    /**
     * Cashiers see what they sold themselves. Managers see the whole branch.
     *
     * @return Builder<Sale>
     */
    private function visible(Request $request): Builder
    {
        $branch = $this->context->branchOrFail();

        return Sale::query()
            ->where('branch_id', $branch->getKey())
            ->unless($request->user()->can('update', $branch), fn (Builder $query) => $query
                ->whereHas('shift', fn (Builder $shift) => $shift->where('opened_by', $request->user()->getKey())));
    }

    private function paymentLabel(int $tenantId, string $code): string
    {
        $method = ConfiguredPaymentMethod::query()
            ->where('tenant_id', $tenantId)
            ->where('code', $code)
            ->first();

        if ($method) {
            return app()->getLocale() === 'bn' ? $method->name_bn : $method->name_en;
        }

        return $code === 'cod' ? 'COD' : ucwords(str_replace('_', ' ', $code));
    }
}
