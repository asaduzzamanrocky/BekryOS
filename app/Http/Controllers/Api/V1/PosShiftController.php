<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Cash\ApproveWithPin;
use App\Actions\Cash\OpenShift;
use App\Actions\Cash\RecordCashMovement;
use App\Enums\CashMovementType;
use App\Http\Controllers\Controller;
use App\Models\CashRegister;
use App\Models\CashShift;
use App\Models\User;
use App\Services\ShiftTotals;
use App\Services\TenantContext;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The signed-in person's own shift in the active branch. */
class PosShiftController extends Controller
{
    private const AMOUNT = ['required', 'integer', 'max:999999999999'];

    public function __construct(private TenantContext $context, private ShiftTotals $totals) {}

    public function show(Request $request, ApproveWithPin $approve): JsonResponse
    {
        $branch = $this->context->branchOrFail();
        $user = $request->user();
        $shift = $this->openShift($user);

        return response()->json([
            'shift' => $shift === null ? null : [
                'id' => $shift->id,
                'register' => $shift->register->name,
                'opened_at' => $shift->opened_at->toIso8601String(),
                'summary' => $this->totals->summary($shift),
            ],
            'registers' => CashRegister::query()
                ->where('branch_id', $branch->getKey())
                ->where('is_active', true)
                ->with('openShift.opener')
                ->orderBy('id')
                ->get()
                ->map(fn (CashRegister $register): array => [
                    'id' => $register->id,
                    'name' => $register->name,
                    'in_use_by' => $register->openShift?->opener->name,
                ]),
            // Above this amount a cashier needs a manager's PIN; null means no limit applies.
            'cash_out_limit_paisa' => $user->can('update', $branch)
                ? null
                : Money::toPaisa($branch->settings->cash_out_limit),
            'approvers' => $approve->approvers($branch)
                ->map(fn (User $approver): array => $approver->only(['id', 'name'])),
        ]);
    }

    public function open(Request $request, OpenShift $open): JsonResponse
    {
        $data = $request->validate([
            'register_id' => ['required', 'integer'],
            'opening_cash_paisa' => [...self::AMOUNT, 'min:0'],
            'notes' => ['nullable', 'string', 'max:240'],
        ]);

        $shift = $open->handle(
            $request->user(),
            (int) $data['register_id'],
            (int) $data['opening_cash_paisa'],
            $data['notes'] ?? null,
        );

        return response()->json(['id' => $shift->id], JsonResponse::HTTP_CREATED);
    }

    public function move(Request $request, RecordCashMovement $record): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in([CashMovementType::CashIn->value, CashMovementType::CashOut->value])],
            'amount_paisa' => [...self::AMOUNT, 'min:1'],
            'reason' => ['required', 'string', 'max:240'],
            'approver_id' => ['nullable', 'integer'],
            'pin' => ['nullable', 'string', 'max:20'],
        ]);

        $movement = $record->handle(
            $this->openShiftOrFail($request->user()),
            $request->user(),
            CashMovementType::from($data['type']),
            (int) $data['amount_paisa'],
            $data['reason'],
            isset($data['approver_id']) ? (int) $data['approver_id'] : null,
            $data['pin'] ?? null,
        );

        return response()->json(['id' => $movement->id], JsonResponse::HTTP_CREATED);
    }

    private function openShift(User $user): ?CashShift
    {
        return CashShift::query()
            ->where('branch_id', $this->context->branchOrFail()->getKey())
            ->where('open_user_id', $user->getKey())
            ->first();
    }

    private function openShiftOrFail(User $user): CashShift
    {
        return $this->openShift($user)
            ?? throw ValidationException::withMessages(['shift' => __('Open the cash register before you continue.')]);
    }
}
