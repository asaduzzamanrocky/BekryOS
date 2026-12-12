<?php

namespace App\Sms;

use LogicException;

/** Not connected yet. Settings does not let anyone choose it. */
class TwilioDriver implements SmsGateway
{
    public function send(string $to, string $message): SmsResult
    {
        throw new LogicException('Twilio is not implemented yet.');
    }
}
