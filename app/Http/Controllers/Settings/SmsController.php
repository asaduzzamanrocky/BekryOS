<?php

namespace App\Http\Controllers\Settings;

use App\Enums\SmsDriver;
use App\Enums\SmsStatus;
use App\Enums\SmsTemplate;
use App\Http\Controllers\Controller;
use App\Rules\Phone;
use App\Services\SmsSender;
use App\Services\TenantContext;
use App\Support\Display;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SmsController extends Controller
{
    public function update(Request $request, TenantContext $context): RedirectResponse
    {
        $available = array_filter(SmsDriver::cases(), fn (SmsDriver $driver): bool => $driver->isAvailable());
        $data = $request->validate([
            'is_enabled' => ['required', 'boolean'],
            'driver' => ['required', Rule::enum(SmsDriver::class)->only($available)],
            'credentials' => ['array:api_key'],
            'credentials.*' => ['nullable', 'string', 'max:2000'],
            'sender_id' => [
                Rule::requiredIf($request->input('driver') !== SmsDriver::Log->value),
                'nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9 ._-]+$/D',
            ],
            'language' => ['required', Rule::in(Display::LOCALES)],
            'owner_phone' => ['nullable', 'string', 'max:30', new Phone],
            'summary_time' => ['required', 'date_format:H:i'],
        ]);

        $settings = $context->tenantOrFail()->smsSettings()->firstOrNew();
        $settings->fill([
            ...Arr::except($data, 'credentials'),
            'owner_phone' => PhoneNumber::normalize($data['owner_phone'] ?? null),
        ])->mergeCredentials($data['credentials'] ?? []);

        if (! $settings->hasCredentials($settings->driver->credentialFields())) {
            throw ValidationException::withMessages(['credentials.api_key' => __('Enter the API key.')]);
        }

        $settings->save();

        return $this->done(__('Settings saved'));
    }

    public function updateTemplate(Request $request, SmsTemplate $template, TenantContext $context): RedirectResponse
    {
        $body = ['bail', 'required', 'string', 'max:500', function (string $attribute, string $value, Closure $fail) use ($template): void {
            preg_match_all('/\{([^{}]*)\}/', $value, $found);
            $unknown = array_diff($found[1], $template->placeholders());

            if ($unknown !== []) {
                $fail(__(':name cannot be used in this message.', ['name' => '{'.reset($unknown).'}']));
            }
        }];
        $data = $request->validate(['enabled' => ['required', 'boolean'], 'en' => $body, 'bn' => $body]);

        $settings = $context->tenantOrFail()->smsSettings()->firstOrNew();
        $settings->templates = [...($settings->templates ?? []), $template->value => [
            'enabled' => $request->boolean('enabled'),
            'en' => $data['en'],
            'bn' => $data['bn'],
        ]];
        $settings->save();

        return $this->done(__('Message saved'));
    }

    public function test(Request $request, SmsSender $sender): RedirectResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:30', new Phone]]);
        $log = $sender->test((string) PhoneNumber::normalize($data['phone']));

        if ($log->status === SmsStatus::Failed) {
            throw ValidationException::withMessages([
                'phone' => __('The SMS was not sent: :reason', ['reason' => (string) $log->provider_response]),
            ]);
        }

        return $this->done($log->status === SmsStatus::Recorded
            ? __('Recorded in the SMS log. Nothing was sent.')
            : __('Test SMS sent'));
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
