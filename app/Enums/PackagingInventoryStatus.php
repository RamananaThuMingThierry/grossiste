<?php

namespace App\Enums;

enum PackagingInventoryStatus: string
{
    case DRAFT = 'DRAFT';
    case IN_PROGRESS = 'IN_PROGRESS';
    case PENDING_VALIDATION = 'PENDING_VALIDATION';
    case VALIDATED = 'VALIDATED';
    case CANCELLED = 'CANCELLED';
}