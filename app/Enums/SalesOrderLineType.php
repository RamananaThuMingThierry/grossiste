<?php

namespace App\Enums;

enum SalesOrderLineType: string
{
    case Product = 'PRODUCT';
    case Service = 'SERVICE';
}
