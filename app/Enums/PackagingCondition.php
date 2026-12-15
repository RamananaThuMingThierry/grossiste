<?php

namespace App\Enums;

enum PackagingCondition: string
{
    case FULL = 'FULL';
    case EMPTY = 'EMPTY';
    case DAMAGED = 'DAMAGED';
}