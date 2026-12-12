<?php

namespace App\Jobs;

use App\Enums\SmsStatus;
use App\Models\SmsLog;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Sends one row of `sms_logs`. It is tried once, because a second try could send it twice. */
class SendSms implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    /** Only ids, so no message or key is copied into the jobs table. */
    public function __construct(private readonly int $tenantId, private readonly int $logId) {}

    public function handle(TenantContext $context): void
    {
        $context->during(Tenant::query()->findOrFail($this->tenantId), function (Tenant $tenant): void {
            // Claimed first, so the same row is never sent twice. If the work stops
            // halfway, the row already says that it failed.
            $claimed = SmsLog::query()->whereKey($this->logId)
                ->where('status', SmsStatus::Queued)
                ->update(['status' => SmsStatus::Failed, 'provider_response' => 'Interrupted while sending.']);

            if ($claimed !== 1) {
                return;
            }

            $log = SmsLog::query()->findOrFail($this->logId);
            $result = $log->driver->gateway($tenant->smsSettings)->send($log->to, $log->message);
            $log->update([
                'status' => $result->status,
                'provider_response' => $result->response,
                'cost' => $result->cost,
            ]);
        });
    }
}
