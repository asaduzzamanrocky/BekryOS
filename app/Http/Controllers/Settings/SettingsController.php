<?php

namespace App\Http\Controllers\Settings;

use App\Enums\AuditAction;
use App\Enums\DeliveryDriver;
use App\Enums\PaymentMethod;
use App\Enums\SmsDriver;
use App\Enums\SmsTemplate;
use App\Enums\StaffRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\DeliveryPartner;
use App\Models\SmsLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use App\Support\AuditPresenter;
use App\Support\Display;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/** The single settings page. Each tab has its own permission and its own data. */
class SettingsController extends Controller
{
    /** Tab => the gate that opens it, or null for everyone. */
    public const TABS = [
        'business' => 'manage-business',
        'branches' => 'manage-branches',
        'receipt' => 'manage-branches',
        'tax' => 'manage-business',
        'cash' => 'manage-branches',
        'sms' => 'manage-business',
        'staff' => 'manage-business',
        'audit' => 'manage-business',
        'preferences' => null,
    ];

    /** @return list<string> */
    public static function tabsFor(User $user): array
    {
        return array_keys(array_filter(
            self::TABS,
            fn (?string $gate): bool => $gate === null || $user->can($gate),
        ));
    }

    public function index(Request $request, TenantContext $context): Response|SymfonyResponse
    {
        if ($request->query('tab') === 'payments') {
            return Inertia::location('/payment-methods');
        }
        if ($request->query('tab') === 'delivery') {
            return Inertia::location('/delivery-zones');
        }
        $user = $request->user();
        $tabs = self::tabsFor($user);
        $tab = $request->query('tab', $tabs[0]);

        abort_unless(is_string($tab) && array_key_exists($tab, self::TABS), 404);
        abort_unless(in_array($tab, $tabs, true), 403);

        return Inertia::render('settings/index', [
            'tab' => $tab,
            'data' => match ($tab) {
                'business' => $this->business($context->tenantOrFail()),
                'branches' => $this->branches($user, $context->tenantOrFail()),
                'receipt' => $this->receipt($user, $context->tenantOrFail()),
                'tax' => $this->tax($context->tenantOrFail()),
                'cash' => $this->cash($user, $context->tenantOrFail()),
                'delivery' => $this->delivery($user, $context->tenantOrFail()),
                'sms' => $this->sms($context->tenantOrFail()),
                'staff' => $this->staff($user, $context->tenantOrFail()),
                'audit' => $this->audit($request, $context->tenantOrFail()),
                // Only people who may approve things need a PIN.
                'preferences' => ['has_approval_pin' => $user->can('manage-branches')
                    ? $this->hasApprovalPin($user, $context->tenantOrFail())
                    : null],
            },
        ]);
    }

    /** @return array<string, mixed> */
    private function business(Tenant $tenant): array
    {
        $settings = $tenant->settings;

        return [
            'name' => $tenant->name,
            'currency_code' => $tenant->currency_code,
            'timezone' => $tenant->timezone,
            ...$settings->only(['phone', 'email', 'address', 'bin_number']),
            'logo_url' => $settings->logoUrl(),
            'currencies' => BusinessSettingsController::CURRENCIES,
            'currency_locked' => BusinessSettingsController::currencyLocked($tenant),
            'timezones' => DateTimeZone::listIdentifiers(),
        ];
    }

    /** @return array<string, mixed> */
    private function branches(User $user, Tenant $tenant): array
    {
        return [
            'can_add' => $user->can('create', Branch::class),
            'branches' => $user->accessibleBranches($tenant)
                ->load('settings')
                ->loadExists('sales')
                ->map(fn (Branch $branch): array => [
                    ...$branch->only(['id', 'name', 'code']),
                    ...$branch->settings->only([
                        'address', 'phone', 'opening_hours', 'receipt_header', 'receipt_footer',
                    ]),
                    // Invoice numbers start with the code, so it is fixed after the first sale.
                    'code_locked' => (bool) $branch->getAttribute('sales_exists'),
                ])
                ->values(),
        ];
    }

    /** @return array<string, mixed> */
    private function receipt(User $user, Tenant $tenant): array
    {
        return [
            'branches' => $user->accessibleBranches($tenant)
                ->load('settings')
                ->map(fn (Branch $branch): array => [
                    ...$branch->only(['id', 'name']),
                    ...$branch->settings->only(['paper_width', 'receipt_language', 'show_logo', 'show_vat', 'receipt_footer']),
                ])
                ->values(),
        ];
    }

    /** @return array<string, mixed> */
    private function tax(Tenant $tenant): array
    {
        return $tenant->settings->only(['vat_rate', 'prices_include_vat']);
    }

    /** @return array<string, mixed> */
    private function payments(User $user, Tenant $tenant): array
    {
        return [
            'methods' => array_map(fn (PaymentMethod $method): array => [
                'value' => $method->value,
                'label' => $method->label(),
                'is_wallet' => $method->isMobileWallet(),
            ], PaymentMethod::cases()),
            'branches' => $user->accessibleBranches($tenant)
                ->load('settings')
                ->map(fn (Branch $branch): array => [
                    ...$branch->only(['id', 'name']),
                    'payment_methods' => $branch->settings->paymentMethodOptions(),
                ])
                ->values(),
        ];
    }

    /** @return array<string, mixed> */
    private function cash(User $user, Tenant $tenant): array
    {
        return [
            'currency_code' => $tenant->currency_code,
            'branches' => $user->accessibleBranches($tenant)
                ->load(['settings', 'registers' => fn ($query) => $query->orderBy('id')])
                ->map(fn (Branch $branch): array => [
                    ...$branch->only(['id', 'name']),
                    'cash_out_limit' => $branch->settings->cash_out_limit,
                    'registers' => $branch->registers->map->only(['id', 'name', 'is_active']),
                ])
                ->values(),
        ];
    }

    /** @return array<string, mixed> */
    private function delivery(User $user, Tenant $tenant): array
    {
        $drivers = array_filter(DeliveryDriver::cases(), fn (DeliveryDriver $driver): bool => $driver !== DeliveryDriver::Manual);

        return [
            'currency_code' => $tenant->currency_code,
            'branches' => $user->accessibleBranches($tenant)
                ->load(['deliveryPartners', 'deliveryZones' => fn ($query) => $query->orderBy('name')])
                ->map(fn (Branch $branch): array => [
                    ...$branch->only(['id', 'name']),
                    'partners' => array_values(array_map(function (DeliveryDriver $driver) use ($branch): array {
                        $partner = $branch->deliveryPartners->firstWhere('driver', $driver) ?? new DeliveryPartner;

                        return [
                            'driver' => $driver->value,
                            'label' => $driver->text(),
                            'is_enabled' => $partner->is_enabled,
                            'saved' => $partner->credentialHints($driver->credentialFields()),
                        ];
                    }, $drivers)),
                    'zones' => $branch->deliveryZones->map->only(['id', 'name', 'charge']),
                ])
                ->values(),
        ];
    }

    /** @return array<string, mixed> */
    private function sms(Tenant $tenant): array
    {
        $settings = $tenant->smsSettings;
        $display = Display::current();

        return [
            ...$settings->only(['is_enabled', 'sender_id', 'language', 'owner_phone', 'summary_time']),
            'driver' => $settings->driver->value,
            'timezone' => $tenant->timezone,
            'drivers' => array_map(fn (SmsDriver $driver): array => [
                'value' => $driver->value,
                'label' => __($driver->text()),
                'available' => $driver->isAvailable(),
                'saved' => (object) $settings->credentialHints($driver->credentialFields()),
            ], SmsDriver::cases()),
            'templates' => array_map(fn (SmsTemplate $template): array => [
                'key' => $template->value,
                'label' => __($template->text()),
                'hint' => __($template->hint()),
                'placeholders' => $template->placeholders(),
                ...$settings->template($template),
            ], SmsTemplate::cases()),
            'logs' => SmsLog::query()->latest('id')->paginate(10)->withQueryString()
                ->through(fn (SmsLog $log): array => [
                    ...$log->only(['id', 'to', 'message', 'provider_response', 'cost']),
                    'status' => $log->status->value,
                    'label' => __($log->template?->text() ?? 'Test SMS'),
                    'sent_at' => $display->dateTime($log->created_at, $tenant->timezone),
                ]),
        ];
    }

    /** @return array<string, mixed> */
    private function audit(Request $request, Tenant $tenant): array
    {
        $filters = $request->validate([
            'user' => ['nullable', 'integer'],
            'branch' => ['nullable', 'integer'],
            'group' => ['nullable', Rule::in(array_keys(AuditAction::GROUPS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $presenter = new AuditPresenter(Display::current(), $tenant->currency_code, $tenant->timezone);

        return [
            'filters' => (object) array_filter($filters, filled(...)),
            'users' => AuditLog::query()->whereNotNull('user_id')
                ->selectRaw('user_id as id, max(user_name) as name')
                ->groupBy('user_id')->orderBy('name')->toBase()->get(),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'groups' => array_map(
                fn (string $group, string $text): array => ['id' => $group, 'name' => __($text)],
                array_keys(AuditAction::GROUPS), AuditAction::GROUPS,
            ),
            'logs' => AuditLog::query()->with('branch')
                ->when($filters['user'] ?? null, fn (Builder $query, $id) => $query->where('user_id', $id))
                ->when($filters['branch'] ?? null, fn (Builder $query, $id) => $query->where('branch_id', $id))
                ->when($filters['group'] ?? null, fn (Builder $query, $group) => $query->whereIn('action', AuditAction::inGroup($group)))
                ->when($filters['from'] ?? null, fn (Builder $query, $day) => $query
                    ->where('created_at', '>=', CarbonImmutable::parse($day, $tenant->timezone)->startOfDay()->utc()))
                ->when($filters['to'] ?? null, fn (Builder $query, $day) => $query
                    ->where('created_at', '<=', CarbonImmutable::parse($day, $tenant->timezone)->endOfDay()->utc()))
                ->latest('id')
                ->paginate(20)->withQueryString()
                ->through($presenter->row(...)),
        ];
    }

    private function hasApprovalPin(User $user, Tenant $tenant): bool
    {
        return $user->tenants()->whereKey($tenant->getKey())->wherePivotNotNull('approval_pin')->exists();
    }

    /** @return array<string, mixed> */
    private function staff(User $user, Tenant $tenant): array
    {
        return [
            'roles' => array_column(StaffRole::cases(), 'value'),
            'branches' => $user->accessibleBranches($tenant)
                ->map(fn (Branch $branch): array => $branch->only(['id', 'name']))
                ->values(),
            'members' => $tenant->users()
                ->with('branches')
                ->withCount('tenants')
                ->orderBy('users.name')
                ->get()
                ->map(fn (User $member): array => [
                    ...$member->only(['id', 'name', 'email']),
                    'role' => $member->pivot?->getAttribute('role'),
                    'is_active' => (bool) $member->pivot?->getAttribute('is_active'),
                    'branch_ids' => $member->branches->modelKeys(),
                    'is_self' => $member->is($user),
                    // Someone who also works for another bakery owns their own login.
                    'login_locked' => $member->getAttribute('tenants_count') > 1,
                ])
                ->values(),
        ];
    }
}
