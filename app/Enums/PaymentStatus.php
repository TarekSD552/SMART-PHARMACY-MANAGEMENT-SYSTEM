<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case UNPAID = 'unpaid';
    case PARTIALLY_PAID = 'partially_paid';
    case PAID = 'paid';
    case DUE = 'due';

    public function label(): string
    {
        return match($this) {
            self::UNPAID => 'Unpaid',
            self::PARTIALLY_PAID => 'Partially Paid',
            self::PAID => 'Paid',
            self::DUE => 'Due',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::UNPAID => 'badge-soft-danger',
            self::PARTIALLY_PAID => 'badge-soft-warning',
            self::PAID => 'badge-soft-success',
            self::DUE => 'badge-soft-warning',
        };
    }
}
