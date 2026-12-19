<?php

namespace App\Enums;

enum CashCountType: string
{
    case OPENING = 'OPENING';
    case INTERMEDIATE = 'INTERMEDIATE';
    case CLOSING = 'CLOSING';
    case VERIFICATION = 'VERIFICATION';
}
