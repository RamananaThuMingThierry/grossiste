<?php

namespace App\Enums;

enum CashSessionStatus: string
{
    case OPEN = 'OPEN';
    case COUNTING = 'COUNTING';
    case PENDING_VALIDATION = 'PENDING_VALIDATION';
    case CLOSED = 'CLOSED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Ouverte',
            self::COUNTING => 'Comptage en cours',
            self::PENDING_VALIDATION => 'En attente de validation',
            self::CLOSED => 'Clôturée',
            self::CANCELLED => 'Annulée',
        };
    }
}
