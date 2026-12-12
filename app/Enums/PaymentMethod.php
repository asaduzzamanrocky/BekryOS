<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Rocket = 'rocket';

    /** The English name, which is also the key its translation is stored under. */
    public function text(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Card => 'Card',
            self::Bkash => 'bKash',
            self::Nagad => 'Nagad',
            self::Rocket => 'Rocket',
        };
    }

    public function label(): string
    {
        return __($this->text());
    }

    /** Mobile wallets are confirmed by hand, so the cashier records a TrxID. */
    public function isMobileWallet(): bool
    {
        return in_array($this, [self::Bkash, self::Nagad, self::Rocket], true);
    }
}
