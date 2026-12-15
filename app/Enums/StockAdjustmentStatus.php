<?php

namespace App\Enums;

enum StockAdjustmentStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING_VALIDATION = 'PENDING_VALIDATION';
    case VALIDATED = 'VALIDATED';
    case CANCELLED = 'CANCELLED';
}
