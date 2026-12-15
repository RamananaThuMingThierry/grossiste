<?php

namespace App\Enums;

enum ProductPriceType: string
{
    case PURCHASE = 'PURCHASE';
    case REFERENCE = 'REFERENCE';

    public function label(): string
    {
        return match ($this) {
            self::PURCHASE => "Prix d'achat",
            self::REFERENCE => 'Valeur de référence',
        };
    }
}
