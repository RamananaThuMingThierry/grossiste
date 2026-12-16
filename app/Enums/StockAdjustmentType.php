<?php

namespace App\Enums;

enum StockAdjustmentType: string
{
    case INVENTORY = 'INVENTORY';
    case DAMAGE = 'DAMAGE';
    case LOSS = 'LOSS';
    case CORRECTION = 'CORRECTION';

    /** @return list<self> */
    public static function manual(): array
    {
        return [self::CORRECTION, self::DAMAGE, self::LOSS];
    }

    public function label(): string
    {
        return match ($this) {
            self::INVENTORY => 'Inventaire',
            self::DAMAGE => 'Détérioration',
            self::LOSS => 'Perte',
            self::CORRECTION => 'Correction',
        };
    }
}
