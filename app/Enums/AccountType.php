<?php

namespace App\Enums;

enum AccountType: string
{
    case CASH = 'cash';
    case BANK = 'bank';
    case MOBILE_BANKING = 'mobile_banking';
    case OTHER = 'other';

    public function label(): string
    {
        return match($this) {
            self::CASH => 'Cash Drawer / Vault',
            self::BANK => 'Commercial Bank Account',
            self::MOBILE_BANKING => 'Mobile Financial Service (MFS)',
            self::OTHER => 'Other Asset / Clearing Account',
        };
    }
}
