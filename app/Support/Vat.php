<?php

namespace App\Support;

/** VAT on an amount after discount, in whole paisa rounded half up. */
final class Vat
{
    /** "7.50" percent becomes 750, so no floating point is involved. */
    public static function basisPoints(string $rate): int
    {
        return Money::toPaisa($rate);
    }

    /**
     * @return array{vat: int, total: int}
     */
    public static function apply(int $netPaisa, int $basisPoints, bool $included): array
    {
        $divisor = $included ? 10_000 + $basisPoints : 10_000;
        $vat = intdiv($netPaisa * $basisPoints + intdiv($divisor, 2), $divisor);

        return ['vat' => $vat, 'total' => $included ? $netPaisa : $netPaisa + $vat];
    }
}
