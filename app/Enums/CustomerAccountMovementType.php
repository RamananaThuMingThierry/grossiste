<?php

namespace App\Enums;

enum CustomerAccountMovementType: string
{
    case OPENING_BALANCE = 'OPENING_BALANCE';
    case INVOICE = 'INVOICE';
    case PAYMENT = 'PAYMENT';
    case CREDIT_NOTE = 'CREDIT_NOTE';
    case REFUND = 'REFUND';
    case ADJUSTMENT = 'ADJUSTMENT';
    case REVERSAL = 'REVERSAL';
}