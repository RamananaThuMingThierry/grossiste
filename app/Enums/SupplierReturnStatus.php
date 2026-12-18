<?php

namespace App\Enums;

enum SupplierReturnStatus: string
{
    case Draft = 'DRAFT';
    case Verified = 'VERIFIED';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Verified => 'Retourné',
            self::Cancelled => 'Annulé',
        };
    }
}
