<?php

namespace App\Couriers;

use App\Enums\DeliveryDriver;
use App\Enums\ParcelStatus;
use App\Models\Branch;
use App\Models\DeliveryParcel;
use App\Support\Money;
use DomainException;

/** Your own rider, or any courier you book yourself. People type the details and the status. */
class ManualCourier implements CourierInterface
{
    public function createParcel(Branch $branch, ParcelDetails $details): DeliveryParcel
    {
        return DeliveryParcel::create([
            'branch_id' => $branch->getKey(),
            'driver' => DeliveryDriver::Manual,
            'courier_name' => $details->courierName,
            'tracking_id' => $details->trackingId,
            'charge' => Money::fromPaisa($details->chargePaisa),
            'cod_amount' => Money::fromPaisa($details->codPaisa),
            'status' => ParcelStatus::Pending,
        ]);
    }

    public function track(DeliveryParcel $parcel): ParcelStatus
    {
        return $parcel->status;
    }

    public function cancel(DeliveryParcel $parcel): DeliveryParcel
    {
        return $this->setStatus($parcel, ParcelStatus::Cancelled);
    }

    public function setStatus(DeliveryParcel $parcel, ParcelStatus $status): DeliveryParcel
    {
        if ($parcel->status->isFinal()) {
            throw new DomainException('This parcel is already finished.');
        }

        $parcel->update(['status' => $status]);

        return $parcel;
    }
}
