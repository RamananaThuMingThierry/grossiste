<?php

namespace App\Enums;

enum PackagingMovementType: string
{
    case OPENING_BALANCE = 'OPENING_BALANCE';

    case INVENTORY_GAIN = 'INVENTORY_GAIN';
    case INVENTORY_LOSS = 'INVENTORY_LOSS';

    case DAMAGE = 'DAMAGE';
    case LOSS = 'LOSS';

    case CONDITION_CHANGE = 'CONDITION_CHANGE';

    case CORRECTION = 'CORRECTION';

    public function label(): string
    {
        return match ($this) {
            self::OPENING_BALANCE => 'Stock initial',
            self::INVENTORY_GAIN => 'Excédent inventaire',
            self::INVENTORY_LOSS => 'Manquant inventaire',
            self::DAMAGE => 'Casse',
            self::LOSS => 'Perte',
            self::CONDITION_CHANGE => 'Changement état',
            self::CORRECTION => 'Correction',
        };
    }
}
