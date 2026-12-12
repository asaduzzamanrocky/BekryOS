<?php

namespace App\Couriers;

use LogicException;

class CourierNotImplemented extends LogicException
{
    public static function for(string $courier): self
    {
        return new self("{$courier} is not implemented yet.");
    }
}
