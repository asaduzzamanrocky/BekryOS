<?php

namespace App\Sms;

use App\Enums\SmsStatus;

/** Sends nothing. The row in `sms_logs` is the record. */
class LogSmsDriver implements SmsGateway
{
    public function send(string $to, string $message): SmsResult
    {
        return new SmsResult(SmsStatus::Recorded, 'Recorded only, not sent.');
    }
}
