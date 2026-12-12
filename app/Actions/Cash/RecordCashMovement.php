<?php

namespace App\Actions\Cash;

use App\Enums\AuditAction;
use App\Enums\CashMovementType;
use App\Models\CashMovement;
use App\Models\CashShift;
use App\Models\User;
use App\Services\Audit;
use App\Services\ShiftTotals;
use App\Services\TenantContext;
use App\Services\Accounting;
use App\Services\AccountResolver;
use App\Support\Display;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Cash put into or taken out of the drawer by hand. */
class RecordCashMovement
{
    public function __construct(
        private TenantContext $context,
        private ShiftTotals $totals,
        private ApproveWithPin $approve,
        private Audit $audit,
        private Accounting $accounting,
        private AccountResolver $accounts,
    ) {}

    public function handle(
        CashShift $shift,
        User $user,
        CashMovementType $type,
        int $amountPaisa,
        string $reason,
        ?int $approverId = null,
        ?string $pin = null,
    ): CashMovement {
        $approver = $type === CashMovementType::CashOut ? $this->approver($shift, $user, $amountPaisa, $approverId, $pin) : null;

        return DB::transaction(function () use ($shift, $user, $type, $amountPaisa, $reason, $approver): CashMovement {
            $shift = CashShift::query()->whereKey($shift->getKey())->lockForUpdate()->firstOrFail();

            if (! $shift->isOpen()) {
                throw ValidationException::withMessages(['shift' => __('This shift is already closed.')]);
            }

            $inDrawer = $this->totals->expectedCash($shift);

            if ($type === CashMovementType::CashOut && $amountPaisa > $inDrawer) {
                throw ValidationException::withMessages(['amount_paisa' => __('There is only :amount in the drawer.', [
                    'amount' => Display::current()->money(Money::fromPaisa($inDrawer), $this->context->tenantOrFail()->currency_code),
                ])]);
            }

            $movement = $shift->movements()->create([
                'branch_id' => $shift->branch_id,
                'type' => $type,
                'amount' => Money::fromPaisa($amountPaisa),
                'reason' => $reason,
                'created_by' => $user->getKey(),
                'approved_by' => $approver?->getKey(),
            ]);
            $cash = $this->accounts->cash($shift->tenant_id, $shift->branch_id);
            $amount = $movement->amount;
            if ($type === CashMovementType::CashIn) {
                $income = $this->accounts->otherIncome($shift->tenant_id, $shift->branch_id);
                $this->accounting->post($shift->tenant_id, $shift->branch_id, $user->id,
                    'cash_movement', $movement->id, 'Cash in: '.$reason, [
                        ['account_id' => $cash->id, 'debit' => $amount],
                        ['account_id' => $income->id, 'credit' => $amount],
                    ]);
            } elseif ($type === CashMovementType::CashOut) {
                $expense = $this->accounts->expense($shift->tenant_id, $shift->branch_id);
                $this->accounting->post($shift->tenant_id, $shift->branch_id, $user->id,
                    'cash_movement', $movement->id, 'Cash out: '.$reason, [
                        ['account_id' => $expense->id, 'debit' => $amount],
                        ['account_id' => $cash->id, 'credit' => $amount],
                    ]);
            }
            $this->audit->record(
                $type === CashMovementType::CashOut ? AuditAction::CashOut : AuditAction::CashIn,
                $reason,
                ['amount' => [null, $movement->amount], 'approved_by' => [null, $approver?->name]],
                $shift->branch_id,
                $user,
            );

            return $movement;
        });
    }

    /** Managers may take out any amount themselves. Cashiers need one above the branch limit. */
    private function approver(CashShift $shift, User $user, int $amountPaisa, ?int $approverId, ?string $pin): ?User
    {
        $limit = Money::toPaisa($shift->branch->settings->cash_out_limit);

        if ($amountPaisa <= $limit) {
            return null;
        }

        if ($user->can('update', $shift->branch)) {
            return $user;
        }

        return $this->approve->handle($shift->branch, $approverId, $pin);
    }
}
