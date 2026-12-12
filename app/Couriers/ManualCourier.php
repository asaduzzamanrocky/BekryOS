<?php

namespace App\Couriers;

use App\Enums\DeliveryDriver;
use App\Enums\ParcelStatus;
use App\Models\Branch;
use App\Models\DeliveryOrder;
use App\Support\Money;
use DomainException;

/** Your own rider, or any courier you book yourself. People type the details and the status. */
class ManualCourier implements CourierInterface
{
    public function createParcel(Branch $branch, ParcelDetails $details): DeliveryOrder
    {
        return DeliveryOrder::create([
            'tenant_id' => $branch->tenant_id,
            'branch_id' => $branch->getKey(),
            'order_type' => 'delivery',
            'customer_name' => $details->courierName,
            'customer_phone' => '',
            'courier_name' => $details->courierName,
            'tracking_id' => $details->trackingId,
            'delivery_charge' => Money::fromPaisa($details->chargePaisa),
            'cod_amount' => Money::fromPaisa($details->codPaisa),
            'payment_mode' => $details->codPaisa > 0 ? 'cod' : 'paid',
            'status' => 'pending',
        ]);
    }

    public function track(DeliveryOrder $parcel): ParcelStatus
    {
        return match ($parcel->status) {
            'pending', 'preparing', 'ready' => ParcelStatus::Pending,
            'out_for_delivery', 'on_the_way' => ParcelStatus::OnTheWay,
            'delivered' => ParcelStatus::Delivered,
            'returned' => ParcelStatus::Returned,
            'cancelled' => ParcelStatus::Cancelled,
        };
    }

    public function cancel(DeliveryOrder $parcel): DeliveryOrder
    {
        return $this->setStatus($parcel, ParcelStatus::Cancelled);
    }

    public function setStatus(DeliveryOrder $parcel, ParcelStatus $status): DeliveryOrder
    {
        if (in_array($parcel->status, ['delivered', 'returned', 'cancelled'], true)) {
            throw new DomainException('This parcel is already finished.');
        }

        $parcel->update(['status' => match ($status) {
            ParcelStatus::Pending => 'pending',
            ParcelStatus::OnTheWay => 'out_for_delivery',
            ParcelStatus::Delivered => 'delivered',
            ParcelStatus::Returned => 'returned',
            ParcelStatus::Cancelled => 'cancelled',
        }]);

        return $parcel;
    }
}
