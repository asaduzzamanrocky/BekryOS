<?php

namespace App\Sms;

use App\Enums\SmsStatus;

final readonly class SmsResult
{
    public function __construct(
        public SmsStatus $status,
        /** What the provider answered. Never put a key in it. */
        public string $response,
        /** Only when the provider says what it charged. */
        public ?string $cost = null,
    ) {}
}
