<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Rocket = 'rocket';

    public function label(): string
    {
        return match ($this) {
            self::Cash => __('Cash'),
            self::Card => __('Card'),
            self::Bkash => __('bKash'),
            self::Nagad => __('Nagad'),
            self::Rocket => __('Rocket'),
        };
    }

    /** Mobile wallets are confirmed by hand, so the cashier records a TrxID. */
    public function isMobileWallet(): bool
    {
        return in_array($this, [self::Bkash, self::Nagad, self::Rocket], true);
    }
}
