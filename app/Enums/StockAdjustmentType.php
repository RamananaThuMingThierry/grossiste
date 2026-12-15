<?php

namespace App\Enums;

enum StockAdjustmentType: string
{
    case INVENTORY = 'INVENTORY';
    case DAMAGE = 'DAMAGE';
    case LOSS = 'LOSS';
    case CORRECTION = 'CORRECTION';
}
