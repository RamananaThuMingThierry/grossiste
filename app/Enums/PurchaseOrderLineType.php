<?php

namespace App\Enums;

enum PurchaseOrderLineType: string
{
    case PRODUCT = 'PRODUCT';
    case SERVICE = 'SERVICE';

    public function label(): string
    {
        return match ($this) {
            self::PRODUCT => 'Produit',
            self::SERVICE => 'Service',
        };
    }
}
