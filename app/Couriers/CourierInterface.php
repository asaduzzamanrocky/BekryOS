<?php

namespace App\Couriers;

use App\Enums\ParcelStatus;
use App\Models\Branch;
use App\Models\DeliveryParcel;

interface CourierInterface
{
    public function createParcel(Branch $branch, ParcelDetails $details): DeliveryParcel;

    /** The latest known status. */
    public function track(DeliveryParcel $parcel): ParcelStatus;

    public function cancel(DeliveryParcel $parcel): DeliveryParcel;
}
