<?php

namespace App\Couriers;

use App\Enums\ParcelStatus;
use App\Models\Branch;
use App\Models\DeliveryOrder;

interface CourierInterface
{
    public function createParcel(Branch $branch, ParcelDetails $details): DeliveryOrder;

    /** The latest known status. */
    public function track(DeliveryOrder $parcel): ParcelStatus;

    public function cancel(DeliveryOrder $parcel): DeliveryOrder;
}
