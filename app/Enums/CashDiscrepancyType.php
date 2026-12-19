<?php

namespace App\Enums;

enum CashDiscrepancyType: string
{
    case SHORTAGE = 'SHORTAGE';
    case SURPLUS = 'SURPLUS';

    public function label(): string
    {
        return match ($this) {
            self::SHORTAGE => 'Manquant de caisse',
            self::SURPLUS => 'Excédent de caisse',
        };
    }
}