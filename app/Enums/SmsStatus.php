<?php

namespace App\Enums;

enum SmsStatus: string
{
    case Queued = 'queued';
    /** The provider accepted the message. */
    case Sent = 'sent';
    /** Written to the log only, because the Log provider never sends. */
    case Recorded = 'recorded';
    case Failed = 'failed';
}
