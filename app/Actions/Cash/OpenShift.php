<?php

namespace App\Actions\Cash;

use App\Enums\AuditAction;
use App\Enums\CashMovementType;
use App\Models\CashRegister;
use App\Models\CashShift;
use App\Models\User;
use App\Services\Audit;
use App\Services\TenantContext;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpenShift
{
    public function __construct(private TenantContext $context, private Audit $audit) {}

    public function handle(User $user, int $registerId, int $openingPaisa, ?string $notes = null): CashShift
    {
        $branch = $this->context->branchOrFail();
        $register = CashRegister::query()
            ->where('branch_id', $branch->getKey())
            ->where('is_active', true)
            ->find($registerId);

        if ($register === null) {
            throw ValidationException::withMessages(['register_id' => __('Choose a register of this branch.')]);
        }

        try {
            return DB::transaction(function () use ($user, $register, $branch, $openingPaisa, $notes): CashShift {
                $shift = CashShift::create([
                    'branch_id' => $branch->getKey(),
                    'register_id' => $register->getKey(),
                    'opened_by' => $user->getKey(),
                    'opened_at' => now(),
                    'opening_cash' => Money::fromPaisa($openingPaisa),
                    'status' => CashShift::OPEN,
                    'notes' => $notes,
                    'open_register_id' => $register->getKey(),
                    'open_user_id' => $user->getKey(),
                ]);
                $shift->movements()->create([
                    'branch_id' => $branch->getKey(),
                    'type' => CashMovementType::Opening,
                    'amount' => Money::fromPaisa($openingPaisa),
                    'created_by' => $user->getKey(),
                ]);

                $this->audit->record(AuditAction::ShiftOpened, $register->name, [
                    'opening_cash' => [null, Money::fromPaisa($openingPaisa)],
                ], $branch->id, $user);

                return $shift;
            });
        } catch (UniqueConstraintViolationException) {
            $own = CashShift::query()->where('branch_id', $branch->getKey())->where('open_user_id', $user->getKey())->exists();

            throw ValidationException::withMessages(['register_id' => $own
                ? __('You already have an open shift in this branch.')
                : __('This register already has an open shift. Close it first or use another register.')]);
        }
    }
}
