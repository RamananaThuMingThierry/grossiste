<?php

namespace App\Enums;

enum StockAlertType: string
{
    case LOW_STOCK = 'LOW_STOCK';
    case OUT_OF_STOCK = 'OUT_OF_STOCK';
    case OVERSTOCK = 'OVERSTOCK';
    case INVENTORY_DISCREPANCY = 'INVENTORY_DISCREPANCY';
    case DAMAGED_STOCK = 'DAMAGED_STOCK';

    public function label(): string
    {
        return match ($this) {
            self::LOW_STOCK => 'Stock sous le seuil',
            self::OUT_OF_STOCK => 'Rupture de stock',
            self::OVERSTOCK => 'Stock au-dessus du maximum',
            self::INVENTORY_DISCREPANCY => 'Écart d’inventaire',
            self::DAMAGED_STOCK => 'Stock endommagé',
        };
    }
}
