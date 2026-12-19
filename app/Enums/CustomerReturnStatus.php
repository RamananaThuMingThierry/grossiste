<?php

namespace App\Enums;

enum CustomerReturnStatus: string
{
    case Draft = 'DRAFT';
    case Verified = 'VERIFIED';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Verified => 'Vérifié',
            self::Cancelled => 'Annulé',
        };
    }
}
