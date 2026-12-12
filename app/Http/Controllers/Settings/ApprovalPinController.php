<?php

namespace App\Http\Controllers\Settings;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

/** A manager's PIN for approving things on a cashier's screen. Only its hash is kept. */
class ApprovalPinController extends Controller
{
    public function update(Request $request, TenantContext $context, Audit $audit): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'pin' => ['required', 'string', 'regex:/^\d{4,8}$/D', 'confirmed'],
        ], ['pin.regex' => __('Use 4 to 8 digits.')]);

        $request->user()->tenants()->updateExistingPivot(
            $context->tenantOrFail()->getKey(),
            ['approval_pin' => Hash::make($data['pin'])],
        );

        $audit->record(AuditAction::PinChanged);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Approval PIN saved')]);

        return back();
    }
}
