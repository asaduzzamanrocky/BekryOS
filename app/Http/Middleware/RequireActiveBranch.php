<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops work that belongs to one shop, such as a sale, from running while an
 * owner is viewing all branches together.
 */
class RequireActiveBranch
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->context->branch() !== null) {
            return $next($request);
        }

        $message = __('Choose a shop from the branch switcher first.');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], Response::HTTP_CONFLICT);
        }

        Inertia::flash('toast', ['type' => 'warning', 'message' => $message]);

        return redirect()->route('dashboard');
    }
}
