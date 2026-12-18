<?php

namespace App\Enums;

enum StockMovementType: string
{
    case OPENING_STOCK = 'opening_stock';
    case PURCHASE = 'purchase';
    case SALE = 'sale';
    case SALES_RETURN = 'sales_return';
    case PURCHASE_RETURN = 'purchase_return';
    case ADJUSTMENT_INCREASE = 'adjustment_increase';
    case ADJUSTMENT_DECREASE = 'adjustment_decrease';
    case DAMAGED = 'damaged';
    case EXPIRED = 'expired';
    case RECALL = 'recall';
    case STOCK_COUNT_DIFFERENCE = 'stock_count_difference';
    case STOCK_COUNT_GAIN = 'stock_count_gain';
    case STOCK_COUNT_LOSS = 'stock_count_loss';
    case DISPOSAL = 'disposal';
    case QUARANTINE = 'quarantine';
    case TRANSFER = 'transfer';

    public function label(): string
    {
        return match($this) {
            self::OPENING_STOCK => 'Opening Stock',
            self::PURCHASE => 'Supplier Purchase Inbound',
            self::SALE => 'POS Dispensary Sale',
            self::SALES_RETURN => 'Customer Sales Return',
            self::PURCHASE_RETURN => 'Supplier Purchase Return',
            self::ADJUSTMENT_INCREASE => 'Stock Adjustment (Increase)',
            self::ADJUSTMENT_DECREASE => 'Stock Adjustment (Decrease)',
            self::DAMAGED => 'Damaged Inventory Write-off',
            self::EXPIRED => 'Expired Inventory Write-off',
            self::RECALL => 'Regulatory Medicine Recall',
            self::STOCK_COUNT_DIFFERENCE => 'Physical Count Discrepancy',
            self::STOCK_COUNT_GAIN => 'Physical Count Gain',
            self::STOCK_COUNT_LOSS => 'Physical Count Loss',
            self::DISPOSAL => 'Stock Disposal Write-off',
            self::QUARANTINE => 'Quarantined / Hold',
            self::TRANSFER => 'Stock Location Transfer',
        };
    }
}
