<?php

namespace App\Enums;

use App\Couriers\CourierInterface;
use App\Couriers\ManualCourier;
use App\Couriers\PathaoCourier;
use App\Couriers\RedxCourier;
use App\Couriers\SteadfastCourier;

enum DeliveryDriver: string
{
    case Manual = 'manual';
    case Steadfast = 'steadfast';
    case Pathao = 'pathao';
    case Redx = 'redx';

    /** The English name, which is also the key its translation is stored under. */
    public function text(): string
    {
        return match ($this) {
            self::Manual => 'Own rider or other courier',
            self::Steadfast => 'Steadfast',
            self::Pathao => 'Pathao',
            self::Redx => 'RedX',
        };
    }

    /**
     * What the partner's API asks for, all of it stored encrypted.
     *
     * @return list<string>
     */
    public function credentialFields(): array
    {
        return match ($this) {
            self::Manual => [],
            self::Steadfast => ['api_key', 'secret_key'],
            self::Pathao => ['client_id', 'client_secret', 'username', 'password'],
            self::Redx => ['access_token'],
        };
    }

    public function courier(): CourierInterface
    {
        return app(match ($this) {
            self::Manual => ManualCourier::class,
            self::Steadfast => SteadfastCourier::class,
            self::Pathao => PathaoCourier::class,
            self::Redx => RedxCourier::class,
        });
    }
}
