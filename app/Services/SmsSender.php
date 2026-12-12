<?php

namespace App\Services;

use App\Enums\SmsStatus;
use App\Enums\SmsTemplate;
use App\Jobs\SendSms;
use App\Models\Branch;
use App\Models\Sale;
use App\Models\SmsLog;
use App\Models\SmsSetting;
use App\Support\Display;
use App\Support\PhoneNumber;
use Carbon\CarbonInterface;

/** Turns events into messages. Everything goes through `sms_logs` and the queue. */
class SmsSender
{
    public function __construct(private readonly TenantContext $context) {}

    /** Goes to the customer on the sale, unless another phone is given. */
    public function saleReceipt(Sale $sale, ?string $phone = null): ?SmsLog
    {
        $settings = $this->settings();
        $to = $phone ?? PhoneNumber::normalize($sale->customer_phone);

        if ($to === null || ! $settings->sends(SmsTemplate::SaleReceipt)) {
            return null;
        }

        return $this->queue($settings, $to, SmsTemplate::SaleReceipt, [
            'customer_name' => $sale->customer_name ?? ($settings->language === 'bn' ? 'গ্রাহক' : 'customer'),
            'invoice_no' => $sale->invoice_no,
            'total' => $this->money($sale->total, $sale->currency_code, $settings->language),
            'bakery_name' => $sale->tenant->name,
            'branch_phone' => $sale->branch->settings->phone ?? $sale->tenant->settings->phone ?? '',
        ], $sale->branch);
    }

    public function dailySummary(int $salesCount, string $total, CarbonInterface $day): ?SmsLog
    {
        $settings = $this->settings();
        $tenant = $this->context->tenantOrFail();
        $to = PhoneNumber::normalize($settings->owner_phone);

        if ($to === null || ! $settings->sends(SmsTemplate::DailySummary)) {
            return null;
        }

        return $this->queue($settings, $to, SmsTemplate::DailySummary, [
            'bakery_name' => $tenant->name,
            'date' => (new Display($settings->language, false))->date($day, $tenant->timezone),
            'sales_count' => (string) $salesCount,
            'total' => $this->money($total, $tenant->currency_code, $settings->language),
        ]);
    }

    /** Sends right away with the saved provider, so the result can be shown. */
    public function test(string $to): SmsLog
    {
        $tenant = $this->context->tenantOrFail();
        $log = $this->log($this->settings(), $to, "{$tenant->name}: test SMS from BakeryOS.");
        SendSms::dispatchSync($tenant->id, $log->id);

        return $log->refresh();
    }

    /** @param  array<string, string>  $values */
    private function queue(SmsSetting $settings, string $to, SmsTemplate $template, array $values, ?Branch $branch = null): SmsLog
    {
        $replacements = [];

        foreach ($values as $name => $value) {
            $replacements['{'.$name.'}'] = $value;
        }

        // strtr replaces in one pass, so a customer called "{total}" stays exactly that.
        $texts = $settings->template($template);
        $message = trim(strtr($settings->language === 'bn' ? $texts['bn'] : $texts['en'], $replacements));
        $log = $this->log($settings, $to, $message, $template, $branch);
        SendSms::dispatch($log->tenant_id, $log->id)->afterCommit();

        return $log;
    }

    private function log(SmsSetting $settings, string $to, string $message, ?SmsTemplate $template = null, ?Branch $branch = null): SmsLog
    {
        return SmsLog::create([
            'branch_id' => $branch?->getKey(),
            'template' => $template,
            'driver' => $settings->driver,
            'to' => $to,
            'message' => $message,
            'status' => SmsStatus::Queued,
        ]);
    }

    /** The ৳ sign would make an English SMS cost more than twice as much. */
    private function money(string $amount, string $currencyCode, string $language): string
    {
        return $language === 'bn'
            ? (new Display('bn', false))->money($amount, $currencyCode)
            : $currencyCode.' '.number_format((float) $amount, 2);
    }

    private function settings(): SmsSetting
    {
        return $this->context->tenantOrFail()->smsSettings()->firstOrNew();
    }
}
