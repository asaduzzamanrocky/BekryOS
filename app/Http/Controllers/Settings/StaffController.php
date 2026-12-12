<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Staff\SaveStaffMember;
use App\Concerns\ProfileValidationRules;
use App\Enums\StaffRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class StaffController extends Controller
{
    use ProfileValidationRules;

    public function store(Request $request, TenantContext $context, SaveStaffMember $save): RedirectResponse
    {
        $save->handle(null, $this->validated($request, $context), $context->tenantOrFail());

        return $this->done(__('Staff member added'));
    }

    public function update(Request $request, TenantContext $context, SaveStaffMember $save, int $member): RedirectResponse
    {
        $user = $this->findMember($context, $member);
        $data = $this->validated($request, $context, $user);

        if ($user->is($request->user()) && ($data['role'] !== StaffRole::Owner->value || ! $data['is_active'])) {
            throw ValidationException::withMessages([
                'role' => __('You cannot remove your own owner access.'),
            ]);
        }

        // Their login also opens another bakery, so it is not this owner's to change.
        if ($user->tenants()->count() > 1 && (
            $data['password'] !== null || $data['email'] !== $user->email || $data['name'] !== $user->name
        )) {
            throw ValidationException::withMessages([
                'email' => __('This person also works for another bakery, so only they can change their name, email and password.'),
            ]);
        }

        $save->handle($user, $data, $context->tenantOrFail());

        return $this->done(__('Staff member updated'));
    }

    public function destroy(Request $request, TenantContext $context, SaveStaffMember $save, int $member): RedirectResponse
    {
        $user = $this->findMember($context, $member);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages([
                'member' => __('You cannot remove yourself.'),
            ]);
        }

        $save->remove($user, $context->tenantOrFail());

        return $this->done(__('Staff member removed'));
    }

    /** Users are global, so a member is only ever looked up through the bakery. */
    private function findMember(TenantContext $context, int $id): User
    {
        return $context->tenantOrFail()->users()->whereKey($id)->firstOrFail();
    }

    /**
     * @return array{name: string, email: string, role: string, branch_ids: list<int>, is_active: bool, password: string|null}
     */
    private function validated(Request $request, TenantContext $context, ?User $member = null): array
    {
        $request->merge(['email' => mb_strtolower((string) $request->input('email'))]);
        $data = $request->validate([
            ...$this->profileRules($member?->getKey()),
            'role' => ['required', Rule::enum(StaffRole::class)],
            'branch_ids' => ['array', Rule::requiredIf($request->input('role') !== StaffRole::Owner->value)],
            'branch_ids.*' => [
                'integer',
                Rule::exists('branches', 'id')->where('tenant_id', $context->tenantOrFail()->getKey()),
            ],
            'is_active' => ['required', 'boolean'],
            'password' => [$member === null ? 'required' : 'nullable', 'string', Password::default(), 'min:8'],
        ], ['branch_ids.required' => __('Choose at least one branch.')]);

        return [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'branch_ids' => array_values(array_unique(array_map(intval(...), $data['branch_ids'] ?? []))),
            'is_active' => (bool) $data['is_active'],
            'password' => $data['password'] ?? null,
        ];
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
