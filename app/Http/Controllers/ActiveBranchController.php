<?php

namespace App\Http\Controllers;

use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ActiveBranchController extends Controller
{
    public function update(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'min:1'],
        ]);

        $branch = $request->user()
            ->branches()
            ->wherePivot('tenant_id', $context->tenantOrFail()->getKey())
            ->where('branches.tenant_id', $context->tenantOrFail()->getKey())
            ->whereKey($validated['branch_id'])
            ->firstOrFail();

        $request->session()->put('active_branch_id', $branch->getKey());

        return back();
    }
}
