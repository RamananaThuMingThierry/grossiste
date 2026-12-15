<?php

namespace App\Enums;

enum StockMovementType: string
{
    case OPENING_BALANCE = 'OPENING_BALANCE';

    case INVENTORY_GAIN = 'INVENTORY_GAIN';
    case INVENTORY_LOSS = 'INVENTORY_LOSS';

    case DAMAGE = 'DAMAGE';
    case LOSS = 'LOSS';
    case CORRECTION = 'CORRECTION';
}
