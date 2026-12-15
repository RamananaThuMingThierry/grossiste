<?php

namespace App\Enums;

enum StockAlertType: string
{
    case LOW_STOCK = 'LOW_STOCK';
    case OUT_OF_STOCK = 'OUT_OF_STOCK';
    case OVERSTOCK = 'OVERSTOCK';
    case INVENTORY_DISCREPANCY = 'INVENTORY_DISCREPANCY';
    case DAMAGED_STOCK = 'DAMAGED_STOCK';
}
