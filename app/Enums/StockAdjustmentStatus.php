<?php

namespace App\Enums;

enum StockAdjustmentStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING_VALIDATION = 'PENDING_VALIDATION';
    case VALIDATED = 'VALIDATED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Brouillon',
            self::PENDING_VALIDATION => 'En attente de validation',
            self::VALIDATED => 'Validé',
            self::CANCELLED => 'Annulé',
        };
    }
}
