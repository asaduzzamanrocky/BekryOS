<?php

namespace App\Couriers;

use App\Enums\ParcelStatus;
use App\Models\Branch;
use App\Models\DeliveryOrder;

/** A partner whose API is not connected yet. It never pretends that a parcel was booked. */
abstract class StubCourier implements CourierInterface
{
    public function createParcel(Branch $branch, ParcelDetails $details): DeliveryOrder
    {
        throw CourierNotImplemented::for(class_basename(static::class));
    }

    public function track(DeliveryOrder $parcel): ParcelStatus
    {
        throw CourierNotImplemented::for(class_basename(static::class));
    }

    public function cancel(DeliveryOrder $parcel): DeliveryOrder
    {
        throw CourierNotImplemented::for(class_basename(static::class));
    }
}
