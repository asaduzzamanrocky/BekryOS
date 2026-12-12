<?php

namespace App\Http\Responses;

use App\Actions\Auth\EnterWorkspace;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shared by password, two-factor and passkey sign-in, so that none of them can
 * skip the workspace access check.
 */
class WorkspaceLoginResponse implements LoginResponse, PasskeyLoginResponse, TwoFactorLoginResponse
{
    public function __construct(private EnterWorkspace $enterWorkspace) {}

    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        $workspace = $request->session()->pull('login.workspace');

        if ($request->routeIs('passkey.login')) {
            $workspace = $request->query('workspace');
        }

        /** @var User $user */
        $user = $request->user();
        $intended = $request->session()->get('url.intended');
        $path = $this->enterWorkspace->handle($request, $user, is_string($workspace) ? $workspace : null);

        // Someone following an email verification link must still reach it.
        if (! $user->hasVerifiedEmail() && is_string($intended)) {
            $path = $intended;
        }

        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false, 'redirect' => $path]);
        }

        // The POS is its own app rather than an Inertia page, so the browser has
        // to load it with a full visit.
        return $path === route('pos', absolute: false)
            ? Inertia::location($path)
            : redirect($path);
    }
}
