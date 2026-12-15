<?php

namespace App\Enums;

enum PackagingCondition: string
{
    case FULL = 'FULL';
    case EMPTY = 'EMPTY';
    case DAMAGED = 'DAMAGED';

    public function label(): string
    {
        return match ($this) {
            self::FULL => 'Plein',
            self::EMPTY => 'Vide',
            self::DAMAGED => 'Endommagé',
        };
    }
}
