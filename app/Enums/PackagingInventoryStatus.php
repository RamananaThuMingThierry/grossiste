<?php

namespace App\Enums;

enum PackagingInventoryStatus: string
{
    case DRAFT = 'DRAFT';
    case IN_PROGRESS = 'IN_PROGRESS';
    case PENDING_VALIDATION = 'PENDING_VALIDATION';
    case VALIDATED = 'VALIDATED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Brouillon',
            self::IN_PROGRESS => 'En cours',
            self::PENDING_VALIDATION => 'En attente de validation',
            self::VALIDATED => 'Validé',
            self::CANCELLED => 'Annulé',
        };
    }
}
