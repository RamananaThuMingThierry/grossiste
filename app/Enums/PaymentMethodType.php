<?php

namespace App\Enums;

enum PaymentMethodType: string
{
    case CASH = 'CASH';
    case MOBILE_MONEY = 'MOBILE_MONEY';
    case BANK_TRANSFER = 'BANK_TRANSFER';
    case CHEQUE = 'CHEQUE';
    case CARD = 'CARD';
    case OTHER = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::CASH => 'Espèces',
            self::MOBILE_MONEY => 'Mobile Money',
            self::BANK_TRANSFER => 'Virement bancaire',
            self::CHEQUE => 'Chèque',
            self::CARD => 'Carte bancaire',
            self::OTHER => 'Autre',
        };
    }
}