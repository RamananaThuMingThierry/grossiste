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

    public function label(): string
    {
        return match ($this) {
            self::OPENING_BALANCE => 'Stock initial',
            self::INVENTORY_GAIN => 'Gain d’inventaire',
            self::INVENTORY_LOSS => 'Perte d’inventaire',
            self::DAMAGE => 'Détérioration',
            self::LOSS => 'Perte',
            self::CORRECTION => 'Correction',
        };
    }
}
