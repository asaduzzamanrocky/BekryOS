<?php

namespace App\Enums;

use App\Models\SmsSetting;
use App\Sms\BulkSmsBdDriver;
use App\Sms\LogSmsDriver;
use App\Sms\SmsGateway;
use App\Sms\SslWirelessDriver;
use App\Sms\TwilioDriver;

enum SmsDriver: string
{
    case Log = 'log';
    case BulkSmsBd = 'bulksmsbd';
    case SslWireless = 'ssl_wireless';
    case Twilio = 'twilio';

    /** The English name, which is also the key its translation is stored under. */
    public function text(): string
    {
        return match ($this) {
            self::Log => 'Log only (nothing is sent)',
            self::BulkSmsBd => 'BulkSMSBD',
            self::SslWireless => 'SSL Wireless',
            self::Twilio => 'Twilio',
        };
    }

    /** Only providers that really send can be chosen. */
    public function isAvailable(): bool
    {
        return in_array($this, [self::Log, self::BulkSmsBd], true);
    }

    /** @return list<string> */
    public function credentialFields(): array
    {
        return $this === self::BulkSmsBd ? ['api_key'] : [];
    }

    public function gateway(SmsSetting $settings): SmsGateway
    {
        return match ($this) {
            self::Log => new LogSmsDriver,
            self::BulkSmsBd => new BulkSmsBdDriver(
                (string) $settings->credential('api_key'),
                (string) $settings->sender_id,
            ),
            self::SslWireless => new SslWirelessDriver,
            self::Twilio => new TwilioDriver,
        };
    }
}
