<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CashRegister;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Registers of one branch. The route checks that the user manages that branch. */
class CashRegisterController extends Controller
{
    public function store(Request $request, Branch $branch): RedirectResponse
    {
        $branch->registers()->create($this->validated($request, $branch));

        return $this->done(__('Register added'));
    }

    public function update(Request $request, Branch $branch, int $register): RedirectResponse
    {
        $register = $branch->registers()->findOrFail($register);
        $data = $this->validated($request, $branch, $register);

        if (! $data['is_active'] && $register->openShift()->exists()) {
            throw ValidationException::withMessages([
                'is_active' => __('Close the open shift on this register first.'),
            ]);
        }

        $register->update($data);

        return $this->done(__('Register updated'));
    }

    public function updateLimit(Request $request, Branch $branch): RedirectResponse
    {
        $data = $request->validate([
            'cash_out_limit' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999.99'],
        ]);
        $branch->settings->fill($data)->save();

        return $this->done(__('Settings saved'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Branch $branch, ?CashRegister $register = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('cash_registers', 'name')
                    ->where('branch_id', $branch->getKey())
                    ->ignore($register?->getKey()),
            ],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
