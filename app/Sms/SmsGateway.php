<?php

namespace App\Sms;

interface SmsGateway
{
    /** @param  string  $to  International number without the plus, such as 8801711000000. */
    public function send(string $to, string $message): SmsResult;
}
