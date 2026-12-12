<?php

namespace App\Support;

final class Money
{
    public static function toPaisa(string $amount): int
    {
        $negative = str_starts_with($amount, '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim($amount, '-'), 2), 2, '0');
        $paisa = ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return $negative ? -$paisa : $paisa;
    }

    public static function fromPaisa(int $amount): string
    {
        $absolute = abs($amount);

        return ($amount < 0 ? '-' : '')
            .intdiv($absolute, 100).'.'
            .str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
