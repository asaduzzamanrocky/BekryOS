<?php

namespace App\Actions\Auth;

use App\Services\LoginWorkspaces;
use Closure;
use Illuminate\Http\Request;

/**
 * First step of the login pipeline: keeps the requested workspace in the session
 * so it survives the two-factor challenge. Access is checked by EnterWorkspace.
 */
class RememberRequestedWorkspace
{
    public function handle(Request $request, Closure $next): mixed
    {
        $validated = $request->validate(
            ['workspace' => ['nullable', 'string', 'regex:'.LoginWorkspaces::PATTERN]],
            ['workspace.*' => __('Choose a valid sign-in option.')],
        );

        $request->session()->put('login.workspace', $validated['workspace'] ?? null);

        return $next($request);
    }
}
