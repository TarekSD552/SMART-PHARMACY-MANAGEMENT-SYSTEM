<?php

namespace App\Enums;

enum SaleStatus: string
{
    case COMPLETED = 'completed';
    case HELD = 'held';
    case CANCELLED = 'cancelled';
    case RETURNED = 'returned';

    public function label(): string
    {
        return match($this) {
            self::COMPLETED => 'Completed',
            self::HELD => 'Held / On Hold',
            self::CANCELLED => 'Cancelled',
            self::RETURNED => 'Returned',
        };
    }
}
