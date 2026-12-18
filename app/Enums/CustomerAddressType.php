<?php

namespace App\Enums;

enum CustomerAddressType: string
{
    case HEAD_OFFICE = 'HEAD_OFFICE';
    case BILLING = 'BILLING';
    case DELIVERY = 'DELIVERY';
    case HOME = 'HOME';
    case OTHER = 'OTHER';
}