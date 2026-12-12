<?php

namespace App\Sms;

use LogicException;

/** Not connected yet. Settings does not let anyone choose it. */
class SslWirelessDriver implements SmsGateway
{
    public function send(string $to, string $message): SmsResult
    {
        throw new LogicException('SSL Wireless is not implemented yet.');
    }
}
