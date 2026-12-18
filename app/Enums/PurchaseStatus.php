<?php

namespace App\Enums;

enum PurchaseStatus: string
{
    case DRAFT = 'draft';
    case PENDING = 'pending';
    case RECEIVED = 'received';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::DRAFT => 'Draft',
            self::PENDING => 'Pending',
            self::RECEIVED => 'Received',
            self::COMPLETED => 'Completed',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::DRAFT => 'badge-soft-secondary',
            self::PENDING => 'badge-soft-warning',
            self::RECEIVED => 'badge-soft-success',
            self::COMPLETED => 'badge-soft-info',
            self::CANCELLED => 'badge-soft-danger',
        };
    }
}
