<?php

namespace App\Enums;

enum CashDiscrepancyStatus: string
{
    case PENDING = 'PENDING';
    case UNDER_REVIEW = 'UNDER_REVIEW';
    case ACCEPTED = 'ACCEPTED';
    case RESOLVED = 'RESOLVED';
    case REJECTED = 'REJECTED';
}