<?php

namespace App\Services;

use App\Enums\CashMovementType;
use App\Models\CashShift;
use App\Models\Payment;
use App\Models\PaymentMethod as ConfiguredPaymentMethod;

/** Adds up a shift from its own records. Everything is in paisa. */
class ShiftTotals
{
    /** @return array<string, int> Amount per movement type. */
    public function movements(CashShift $shift): array
    {
        // Whole paisa per row, so the sum is exact in every database.
        $sums = $shift->movements()->toBase()
            ->selectRaw('type, SUM(ROUND(amount * 100)) AS paisa')
            ->groupBy('type')
            ->pluck('paisa', 'type');
        $totals = [];

        foreach (CashMovementType::cases() as $type) {
            $totals[$type->value] = (int) $sums->get($type->value, 0);
        }

        return $totals;
    }

    /** What should be in the drawer: opening + sales − refunds + cash in − cash out. */
    public function expectedCash(CashShift $shift): int
    {
        $expected = 0;

        foreach ($this->movements($shift) as $type => $paisa) {
            $type = CashMovementType::from($type);

            if ($type !== CashMovementType::ClosingAdjustment) {
                $expected += $type->takesCashOut() ? -$paisa : $paisa;
            }
        }

        return $expected;
    }

    /**
     * @return array{sales_count: int, sales_paisa: int, expected_paisa: int, movements: array<string, int>, methods: list<array{method: string, label: string, paisa: int}>}
     */
    public function summary(CashShift $shift): array
    {
        $methods = Payment::query()->toBase()
            ->join('sales', 'sales.id', '=', 'payments.sale_id')
            ->where('sales.shift_id', $shift->getKey())
            ->selectRaw('payments.method AS method, SUM(ROUND(payments.amount * 100)) AS paisa')
            ->groupBy('payments.method')
            ->pluck('paisa', 'method');
        $configuredMethods = ConfiguredPaymentMethod::query()
            ->where('tenant_id', $shift->tenant_id)
            ->get()
            ->keyBy('code');
        $byMethod = [];

        foreach ($methods as $code => $paisa) {
            $method = $configuredMethods->get($code);
            $byMethod[] = [
                'method' => $code,
                'label' => $method
                    ? (app()->getLocale() === 'bn' ? $method->name_bn : $method->name_en)
                    : ucwords(str_replace('_', ' ', $code)),
                'paisa' => (int) $paisa,
            ];
        }

        return [
            'sales_count' => $shift->sales()->count(),
            'sales_paisa' => array_sum(array_column($byMethod, 'paisa')),
            'expected_paisa' => $this->expectedCash($shift),
            'movements' => $this->movements($shift),
            'methods' => $byMethod,
        ];
    }
}
