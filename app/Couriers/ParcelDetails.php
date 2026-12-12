<?php

namespace App\Couriers;

use InvalidArgumentException;

final readonly class ParcelDetails
{
    public function __construct(
        public string $courierName,
        public ?string $trackingId,
        public int $chargePaisa,
        /** Cash the rider collects from the customer. */
        public int $codPaisa = 0,
    ) {
        if ($chargePaisa < 0 || $codPaisa < 0) {
            throw new InvalidArgumentException('Parcel amounts cannot be negative.');
        }
    }
}
