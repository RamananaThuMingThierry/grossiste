<?php

namespace App\Enums;

enum RoleEnum: string
{
    case SUPER_ADMIN = 'SUPER_ADMIN';
    case ADMIN = 'ADMIN';
    case DEPOT_MANAGER = 'DEPOT_MANAGER';
    case CASHIER = 'CASHIER';
    case STOCK_MANAGER = 'STOCK_MANAGER';
    case WAREHOUSE_AGENT = 'WAREHOUSE_AGENT';
    case DELIVERY_AGENT = 'DELIVERY_AGENT';
    case ACCOUNTANT = 'ACCOUNTANT';
    case AUDITOR = 'AUDITOR';
}
