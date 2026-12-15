<?php

namespace App\Enums;

enum PackagingAlertSeverity: string
{
    case CRITICAL = 'CRITICAL';
    case WARNING = 'WARNING';
    case INFO = 'INFO';

    public function label(): string
    {
        return match ($this) {
            self::CRITICAL => 'Critique',
            self::WARNING => 'À surveiller',
            self::INFO => 'Information',
        };
    }
}
