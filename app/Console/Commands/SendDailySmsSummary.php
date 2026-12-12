<?php

namespace App\Console\Commands;

use App\Enums\SmsTemplate;
use App\Models\Sale;
use App\Models\SmsSetting;
use App\Models\Tenant;
use App\Services\SmsSender;
use App\Services\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class SendDailySmsSummary extends Command
{
    protected $signature = 'sms:daily-summary';

    protected $description = 'Text each owner the day’s sales once their chosen time has passed';

    public function handle(TenantContext $context, SmsSender $sender): int
    {
        // One bakery with a problem must not stop the others.
        Tenant::query()->get()->each(fn (Tenant $tenant) => rescue(
            fn () => $context->during($tenant, fn (Tenant $tenant) => $this->summarize($tenant, $sender)),
        ));

        return self::SUCCESS;
    }

    private function summarize(Tenant $tenant, SmsSender $sender): void
    {
        $settings = $tenant->smsSettings;
        $now = now($tenant->timezone);

        if ($settings->owner_phone === null
            || ! $settings->sends(SmsTemplate::DailySummary)
            || $now->format('H:i') < $settings->summary_time) {
            return;
        }

        // Claims the day, so overlapping runs cannot send it twice.
        $claimed = SmsSetting::query()->whereKey($settings->getKey())
            ->where(fn (Builder $query) => $query
                ->whereNull('last_summary_on')
                ->orWhereDate('last_summary_on', '<', $now->toDateString()))
            ->update(['last_summary_on' => $now->toDateString()]);

        if ($claimed !== 1) {
            return;
        }

        $sales = Sale::query()
            ->where('status', 'completed')
            ->whereBetween('sold_at', [$now->startOfDay()->utc(), $now->endOfDay()->utc()]);

        $sender->dailySummary($sales->count(), (string) $sales->sum('total'), $now);
    }
}
