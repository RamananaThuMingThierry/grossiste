<?php

namespace App\Enums;

enum StockInventoryType: string
{
    case FULL = 'FULL';
    case PARTIAL = 'PARTIAL';
    case CYCLE = 'CYCLE';
}
