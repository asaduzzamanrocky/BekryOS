<?php

namespace App\Enums;

enum StaffRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Cashier = 'cashier';
}
