<?php

namespace App\Enums;

enum GoodsReceiptStatus: string
{
    case DRAFT = 'DRAFT';
    case VERIFIED = 'VERIFIED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Brouillon',
            self::VERIFIED => 'Réceptionnée',
            self::CANCELLED => 'Annulée',
        };
    }
}
