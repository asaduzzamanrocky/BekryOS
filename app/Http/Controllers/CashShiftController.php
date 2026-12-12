<?php

namespace App\Http\Controllers;

use App\Actions\Cash\CloseShift;
use App\Enums\AuditAction;
use App\Models\Branch;
use App\Models\CashMovement;
use App\Models\CashShift;
use App\Services\Audit;
use App\Services\ShiftTotals;
use App\Services\TenantContext;
use App\Support\Display;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

/** The managers' list of shifts, and what can be done with one shift from anywhere. */
class CashShiftController extends Controller
{
    public function __construct(private TenantContext $context, private ShiftTotals $totals) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'branch' => ['nullable', 'integer'],
            'cashier' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in([CashShift::OPEN, CashShift::CLOSED, 'review'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $timezone = $this->context->timezone();
        $display = Display::current();

        $shifts = $this->inView()
            ->with(['branch', 'register', 'opener'])
            ->when($filters['branch'] ?? null, fn (Builder $query, $id) => $query->where('branch_id', $id))
            ->when($filters['cashier'] ?? null, fn (Builder $query, $id) => $query->where('opened_by', $id))
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $status === 'review'
                ? $query->where('difference', '!=', 0)->whereNull('approved_at')
                : $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, $day) => $query
                ->where('opened_at', '>=', CarbonImmutable::parse($day, $timezone)->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn (Builder $query, $day) => $query
                ->where('opened_at', '<=', CarbonImmutable::parse($day, $timezone)->endOfDay()->utc()))
            ->orderByDesc('opened_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (CashShift $shift): array => $this->row($shift, $display, $timezone));

        return Inertia::render('cash-shifts/index', [
            'currencyCode' => $this->context->tenantOrFail()->currency_code,
            'filters' => (object) array_filter($filters, filled(...)),
            'shifts' => $shifts,
            'filterBranches' => $this->context->branches()
                ->map(fn (Branch $branch): array => $branch->only(['id', 'name']))
                ->values(),
            'cashiers' => $this->inView()->with('opener')->select('opened_by')->distinct()->get()
                ->map(fn (CashShift $shift): array => ['id' => $shift->opened_by, 'name' => $shift->opener->name])
                ->sortBy('name')
                ->values(),
        ]);
    }

    /** Everything the details dialog shows. */
    public function show(Request $request, CashShift $shift): JsonResponse
    {
        $timezone = $shift->branch->timezone;
        $display = Display::current();

        return response()->json([
            ...$this->row($shift, $display, $timezone),
            'closed_by' => $shift->closer?->name,
            'approved_by' => $shift->approver?->name,
            'notes' => $shift->notes,
            'can_approve' => $this->needsReview($shift) && $request->user()->can('approve', $shift),
            'summary' => $this->totals->summary($shift),
            'movements' => $shift->movements()->with(['creator', 'approver'])->orderBy('id')->get()
                ->map(fn (CashMovement $movement): array => [
                    'id' => $movement->id,
                    'time' => $display->dateTime($movement->created_at, $timezone),
                    'type' => __($movement->type->text()),
                    'amount_paisa' => ($movement->type->takesCashOut() ? -1 : 1) * Money::toPaisa($movement->amount),
                    'reason' => $movement->reason,
                    'by' => $movement->creator->name,
                    'approved_by' => $movement->approver?->name,
                ]),
        ]);
    }

    public function close(Request $request, CashShift $shift, CloseShift $close): JsonResponse
    {
        $data = $request->validate([
            'counted_cash_paisa' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'notes' => ['nullable', 'string', 'max:240'],
        ]);
        $shift = $close->handle($shift, $request->user(), (int) $data['counted_cash_paisa'], $data['notes'] ?? null);

        return response()->json([
            'id' => $shift->id,
            'difference_paisa' => Money::toPaisa((string) $shift->difference),
        ]);
    }

    public function approve(Request $request, CashShift $shift, Audit $audit): HttpResponse
    {
        if (! $this->needsReview($shift)) {
            throw ValidationException::withMessages(['shift' => __('This shift does not need approval.')]);
        }

        $shift->fill(['approved_by' => $request->user()->id, 'approved_at' => now()])->save();
        $audit->record(AuditAction::ShiftApproved, "{$shift->register->name}, {$shift->opener->name}", [
            'difference' => [null, $shift->difference],
        ], $shift->branch_id);

        return response()->noContent();
    }

    public function report(CashShift $shift): View
    {
        $shift->load(['branch.settings', 'branch.tenant', 'register', 'opener', 'closer', 'approver']);

        return view('cash-shifts.report', [
            'shift' => $shift,
            'summary' => $this->totals->summary($shift),
            'movements' => $shift->movements()
                ->whereIn('type', ['cash_in', 'cash_out', 'refund'])
                ->with('approver')
                ->orderBy('id')
                ->get(),
            'display' => Display::current(),
            'timezone' => $shift->branch->timezone,
        ]);
    }

    /** @return Builder<CashShift> */
    private function inView(): Builder
    {
        return CashShift::query()->whereIn('branch_id', $this->context->branchIds());
    }

    private function needsReview(CashShift $shift): bool
    {
        return ! $shift->isOpen()
            && $shift->approved_at === null
            && Money::toPaisa((string) $shift->difference) !== 0;
    }

    /** @return array<string, mixed> */
    private function row(CashShift $shift, Display $display, string $timezone): array
    {
        return [
            'id' => $shift->id,
            'branch' => $shift->branch->name,
            'register' => $shift->register->name,
            'cashier' => $shift->opener->name,
            'opened_at' => $display->dateTime($shift->opened_at, $timezone),
            'closed_at' => $shift->closed_at === null ? null : $display->dateTime($shift->closed_at, $timezone),
            'status' => $shift->status,
            'counted_paisa' => $shift->counted_cash === null ? null : Money::toPaisa($shift->counted_cash),
            'difference_paisa' => $shift->difference === null ? null : Money::toPaisa($shift->difference),
            'needs_review' => $this->needsReview($shift),
        ];
    }
}
