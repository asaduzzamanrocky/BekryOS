<?php

namespace App\Actions\Cash;

use App\Enums\AuditAction;
use App\Enums\CashMovementType;
use App\Models\CashShift;
use App\Models\User;
use App\Services\Audit;
use App\Services\ShiftTotals;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseShift
{
    public function __construct(private ShiftTotals $totals, private Audit $audit) {}

    public function handle(CashShift $shift, User $user, int $countedPaisa, ?string $notes): CashShift
    {
        return DB::transaction(function () use ($shift, $user, $countedPaisa, $notes): CashShift {
            // Checkout locks the same row, so no sale can slip in while closing.
            $shift = CashShift::query()->whereKey($shift->getKey())->lockForUpdate()->firstOrFail();

            if (! $shift->isOpen()) {
                throw ValidationException::withMessages(['shift' => __('This shift is already closed.')]);
            }

            $expected = $this->totals->expectedCash($shift);
            $difference = $countedPaisa - $expected;

            if ($difference !== 0 && blank($notes)) {
                throw ValidationException::withMessages([
                    'notes' => __('Write a note that explains the difference.'),
                ]);
            }

            if ($difference !== 0) {
                $shift->movements()->create([
                    'branch_id' => $shift->branch_id,
                    'type' => CashMovementType::ClosingAdjustment,
                    'amount' => Money::fromPaisa($difference),
                    'reason' => $notes,
                    'created_by' => $user->getKey(),
                ]);
            }

            $shift->fill([
                'status' => CashShift::CLOSED,
                'closed_by' => $user->getKey(),
                'closed_at' => now(),
                'expected_cash' => Money::fromPaisa($expected),
                'counted_cash' => Money::fromPaisa($countedPaisa),
                'difference' => Money::fromPaisa($difference),
                'notes' => implode("\n", array_filter([$shift->notes, $notes])) ?: null,
                'open_register_id' => null,
                'open_user_id' => null,
            ])->save();

            $this->audit->record(AuditAction::ShiftClosed, "{$shift->register->name}, {$shift->opener->name}", [
                'expected_cash' => [null, Money::fromPaisa($expected)],
                'counted_cash' => [null, Money::fromPaisa($countedPaisa)],
                'difference' => [null, Money::fromPaisa($difference)],
            ], $shift->branch_id, $user);

            return $shift;
        });
    }
}
