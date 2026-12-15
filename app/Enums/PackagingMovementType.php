<?php

namespace App\Enums;

enum PackagingMovementType: string
{
    case OPENING_BALANCE = 'OPENING_BALANCE';
    case INVENTORY_GAIN = 'INVENTORY_GAIN';
    case INVENTORY_LOSS = 'INVENTORY_LOSS';
    case DAMAGE = 'DAMAGE';
    case CONDITION_CHANGE = 'CONDITION_CHANGE';
    case CORRECTION = 'CORRECTION';
}