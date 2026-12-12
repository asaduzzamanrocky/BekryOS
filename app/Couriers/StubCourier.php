<?php

namespace App\Couriers;

use App\Enums\ParcelStatus;
use App\Models\Branch;
use App\Models\DeliveryParcel;

/** A partner whose API is not connected yet. It never pretends that a parcel was booked. */
abstract class StubCourier implements CourierInterface
{
    public function createParcel(Branch $branch, ParcelDetails $details): DeliveryParcel
    {
        throw CourierNotImplemented::for(class_basename(static::class));
    }

    public function track(DeliveryParcel $parcel): ParcelStatus
    {
        throw CourierNotImplemented::for(class_basename(static::class));
    }

    public function cancel(DeliveryParcel $parcel): DeliveryParcel
    {
        throw CourierNotImplemented::for(class_basename(static::class));
    }
}
