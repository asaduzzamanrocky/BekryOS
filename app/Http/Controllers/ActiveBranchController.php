<?php

namespace App\Http\Controllers;

use App\Actions\Auth\EnterWorkspace;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActiveBranchController extends Controller
{
    public function update(
        Request $request,
        TenantContext $context,
        EnterWorkspace $workspace,
    ): RedirectResponse {
        $tenant = $context->tenantOrFail();
        abort_unless($request->user()->isAdminOf($tenant), Response::HTTP_FORBIDDEN);

        $validated = $request->validate([
            // A null branch means the "All branches" view.
            'branch_id' => ['present', 'nullable', 'integer', 'min:1'],
        ]);

        $branch = $validated['branch_id'] === null
            ? null
            : $request->user()->accessibleBranches($tenant)->firstWhere('id', (int) $validated['branch_id']);

        abort_if($validated['branch_id'] !== null && $branch === null, Response::HTTP_NOT_FOUND);

        $workspace->activate($request, $tenant, $branch);

        return back();
    }
}
