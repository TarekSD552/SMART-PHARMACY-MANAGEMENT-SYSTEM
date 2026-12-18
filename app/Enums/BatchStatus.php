<?php

namespace App\Enums;

enum BatchStatus: string
{
    case ACTIVE = 'active';
    case NEAR_EXPIRY = 'near_expiry';
    case EXPIRED = 'expired';
    case RECALLED = 'recalled';
    case DEPLETED = 'depleted';

    public function label(): string
    {
        return match($this) {
            self::ACTIVE => 'Active / In Stock',
            self::NEAR_EXPIRY => 'Near Expiry (<90 Days)',
            self::EXPIRED => 'Expired',
            self::RECALLED => 'Recalled (Quarantine)',
            self::DEPLETED => 'Depleted (Out of Stock)',
        };
    }
}
