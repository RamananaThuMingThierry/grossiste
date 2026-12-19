<?php

namespace App\Enums;

enum SalesOrderStatus: string
{
    case Draft = 'DRAFT';
    case Validated = 'VALIDATED';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Validated => 'Validée',
            self::Cancelled => 'Annulée',
        };
    }
}
