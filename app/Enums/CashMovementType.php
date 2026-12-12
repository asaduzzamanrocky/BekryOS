<?php

namespace App\Enums;

enum CashMovementType: string
{
    case Opening = 'opening';
    case Sale = 'sale';
    case Refund = 'refund';
    case CashIn = 'cash_in';
    case CashOut = 'cash_out';
    /** The counted difference when the shift was closed. The only type that can be negative. */
    case ClosingAdjustment = 'closing_adjustment';

    /** The English name, which is also the key its translation is stored under. */
    public function text(): string
    {
        return match ($this) {
            self::Opening => 'Opening cash',
            self::Sale => 'Cash sale',
            self::Refund => 'Refund',
            self::CashIn => 'Cash in',
            self::CashOut => 'Cash out',
            self::ClosingAdjustment => 'Closing difference',
        };
    }

    public function takesCashOut(): bool
    {
        return in_array($this, [self::Refund, self::CashOut], true);
    }
}
