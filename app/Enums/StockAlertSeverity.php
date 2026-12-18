<?php

namespace App\Enums;

enum StockAlertSeverity: string
{
    case INFO = 'INFO';
    case WARNING = 'WARNING';
    case CRITICAL = 'CRITICAL';

    public function label(): string
    {
        return match ($this) {
            self::CRITICAL => 'Critique',
            self::WARNING => 'À surveiller',
            self::INFO => 'Information',
        };
    }
}
