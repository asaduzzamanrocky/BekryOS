<?php

namespace App\Enums;

enum ParcelStatus: string
{
    case Pending = 'pending';
    case OnTheWay = 'on_the_way';
    case Delivered = 'delivered';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Returned, self::Cancelled], true);
    }
}
