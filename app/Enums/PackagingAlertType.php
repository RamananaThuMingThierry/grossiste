<?php

namespace App\Enums;

enum PackagingAlertType: string
{
    case LOW_STOCK = 'LOW_STOCK';
    case DAMAGED_STOCK = 'DAMAGED_STOCK';
    case DEPOSIT_MISSING = 'DEPOSIT_MISSING';
    case DEPOSIT_UNEXPECTED = 'DEPOSIT_UNEXPECTED';

    public function label(): string
    {
        return match ($this) {
            self::LOW_STOCK => 'Stock sous le seuil',
            self::DAMAGED_STOCK => 'Emballages endommagés',
            self::DEPOSIT_MISSING => 'Consigne sans montant',
            self::DEPOSIT_UNEXPECTED => 'Montant de consigne non appliqué',
        };
    }
}
